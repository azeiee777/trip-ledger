// Receipt picker for the expense form. Photos are redrawn at a sensible size
// before upload: smaller files on mobile data, and the GPS location and other
// hidden details in the photo never leave the phone.
const LIMIT = 8 * 1024 * 1024;

export default (existing = null, existingIsPdf = false) => ({
    existing,
    existingIsPdf,
    preview: null,
    name: '',
    isPdf: false,
    busy: false,
    removed: false,
    error: '',

    async pick(event) {
        const input = event.target;
        const file = input.files[0];
        this.error = '';

        if (! file) {
            this.reset();
            return;
        }

        this.removed = false;
        this.name = file.name;
        this.isPdf = file.type === 'application/pdf';
        this.preview = null;

        if (file.type.startsWith('image/')) {
            this.busy = true;
            const smaller = await shrink(file).catch(() => null);
            this.busy = false;

            if (smaller) {
                const list = new DataTransfer();
                list.items.add(smaller);
                input.files = list.files;
            }

            // Only show what the browser can draw
            if (smaller || /^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
                this.preview = URL.createObjectURL(input.files[0]);
            }
        }

        if (input.files[0].size > LIMIT) {
            this.error = 'The receipt can be at most 8 MB. Try a photo instead of a scan.';
            this.reset();
        }
    },

    reset() {
        this.$refs.file.value = '';
        this.preview = null;
        this.name = '';
        this.isPdf = false;
    },

    remove() {
        this.reset();
        this.removed = true;
    },

    get hasNew() {
        return this.name !== '';
    },

    get showsExisting() {
        return this.existing && ! this.removed && ! this.hasNew;
    },
});

async function shrink(file, max = 1800, quality = 0.82) {
    // Browsers that cannot read the format (HEIC outside Safari) send the original
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, max / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    const context = canvas.getContext('2d');
    context.fillStyle = '#fff'; // JPEG would turn transparency black
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

    return blob ? new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : null;
}
