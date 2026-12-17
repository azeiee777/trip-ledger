{{-- Load the page behind a link while the pointer is still on its way to the click.
     Only plain screens: never downloads, invites or anything that acts on a visit. --}}
<script type="speculationrules">
{"prefetch":[{"source":"document","eagerness":"moderate","where":{"and":[
    {"href_matches":["/dashboard*","/trips*","/people*","/expenses*","/settlements*","/reports*","/activity*","/profile"]},
    {"not":{"href_matches":["/*/export*","/expenses/export*","/trips/*/invite/*","/trips/*/verify-otp*"]}},
    {"not":{"selector_matches":"[data-no-prefetch]"}}
]}}]}
</script>
