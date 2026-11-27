<?php
/** Configure a real recipient and PHP mail() transport; no invented address. */
return [
 'enabled'=>getenv('FOODSHARE_CONTACT_ENABLED') === '1',
 'to'=>getenv('FOODSHARE_CONTACT_TO') ?: '',
 'from'=>getenv('FOODSHARE_CONTACT_FROM') ?: '',
];
