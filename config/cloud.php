<?php

/*
|--------------------------------------------------------------------------
| Smart Home cloud relay
|--------------------------------------------------------------------------
|
| Timing and limits from docs/CLOUD_PROTOCOL.md (section 6). The defaults
| match the contract; change them only together with the firmware and the
| app.
|
*/

return [

    // A module counts as online when its last sync is at most this many seconds old.
    'offline_after_seconds' => 30,

    // A command still queued after this many seconds is dropped (the app gets TIMEOUT).
    'command_expiry_seconds' => 15,

    // How long the app request waits for the module's result.
    'app_result_wait_seconds' => 10,

    // The longest a device sync may hold the request open (the device's "wait" is capped to this).
    // Short on purpose: a result the module has finished is sent on its next sync, so a long
    // hold delays every command the app sees. The module's own cycle is about a second.
    'sync_max_wait_seconds' => 1,

    // How often the long-poll and the app wait re-check the database.
    'poll_interval_milliseconds' => 250,

    // Commands handed out per sync.
    'sync_max_commands' => 4,

    // Messages per sync, each message's JSON size, and the whole body size.
    'sync_max_messages' => 16,
    'sync_max_message_bytes' => 2048,
    'sync_max_body_bytes' => 32768,

];
