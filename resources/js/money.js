// Same rules as Modules\Core\Support\Money: integer paise, left-over paise go to
// the largest remainder and then to the earliest person. The preview in the form
// therefore matches what gets stored.

export const toMinor = (value) => Math.round((parseFloat(value) || 0) * 100);

export const toInput = (minor) => (minor / 100).toFixed(2);

const formatter = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });

export const format = (minor) => formatter.format(minor / 100);

export function allocate(total, weights) {
    const sum = weights.reduce((a, b) => a + b, 0);

    if (sum <= 0) {
        return weights.map(() => 0);
    }

    const shares = weights.map((weight) => Math.floor((total * weight) / sum));
    const left = total - shares.reduce((a, b) => a + b, 0);

    weights
        .map((weight, index) => [index, (total * weight) % sum])
        .sort((a, b) => b[1] - a[1] || a[0] - b[0])
        .slice(0, left)
        .forEach(([index]) => {
            shares[index] += 1;
        });

    return shares;
}
