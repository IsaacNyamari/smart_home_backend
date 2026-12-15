<x-layouts::app :title="__('Setup guide')">
    <div class="mx-auto max-w-3xl space-y-8">
        <div>
            <flux:heading size="xl">{{ __('Setup guide') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Add a module to your account in about ten minutes. You need the module, a USB data cable, your Wi-Fi name and password, and Google Chrome.') }}</flux:text>
        </div>

        <ol class="space-y-6">
            <li class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading>{{ __('1. Sign in') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Your administrator creates your account and emails you a link to set your password. Sign in at the login page. Accounts cannot be created from the website.') }}</flux:text>
            </li>

            <li class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading>{{ __('2. Get what you need') }}</flux:heading>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-zinc-600 dark:text-zinc-400">
                    <li>{{ __('The module (ESP32) and a USB data cable. A charge-only cable will not work.') }}</li>
                    <li>{{ __('A computer with Google Chrome. Phones may work, depending on Chrome and your USB adapter.') }}</li>
                    <li>{{ __('Your Wi-Fi name and password. The module needs a 2.4 GHz network.') }}</li>
                </ul>
            </li>

            <li class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading>{{ __('3. Add the module') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Open Modules, enter a name such as "Living room" and the module\'s device ID (for example ESP32-001). Click Add module. A set-up panel opens.') }}</flux:text>
            </li>

            <li class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading>{{ __('4. Install the firmware') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Connect the module to the computer with the USB cable. In the set-up panel, click the install button, choose the module\'s port and wait until it reports that the install finished.') }}</flux:text>
            </li>

            <li class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading>{{ __('5. Send the settings') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Keep the module connected. Enter your Wi-Fi name and password, then click Send settings to module. Choose the module\'s port again if asked. The module restarts and connects to the cloud.') }}</flux:text>
            </li>

            <li class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading>{{ __('6. Check that it works') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Within a minute the module shows Online on the Modules page. In the app it shows Connected with a Cloud badge. Disconnect the USB cable once the module is online.') }}</flux:text>
            </li>
        </ol>

        <div class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            <flux:heading>{{ __('Troubleshooting') }}</flux:heading>
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="font-medium">{{ __('The module stays Offline') }}</dt>
                    <dd class="text-zinc-600 dark:text-zinc-400">{{ __('Check the Wi-Fi name and password, make sure the network is 2.4 GHz, and move the module closer to the router. Then send the settings again.') }}</dd>
                </div>
                <div>
                    <dt class="font-medium">{{ __('The install or send step cannot find the module') }}</dt>
                    <dd class="text-zinc-600 dark:text-zinc-400">{{ __('Use a data cable, not a charge-only cable. Close other programs that use the module\'s port, such as the Arduino IDE, and try again.') }}</dd>
                </div>
                <div>
                    <dt class="font-medium">{{ __('The module was moved to a new owner or the token was lost') }}</dt>
                    <dd class="text-zinc-600 dark:text-zinc-400">{{ __('On the Modules page, click New token, then repeat steps 4 and 5. The old token stops working straight away.') }}</dd>
                </div>
                <div>
                    <dt class="font-medium">{{ __('The app shows "Connection failed" for one appliance') }}</dt>
                    <dd class="text-zinc-600 dark:text-zinc-400">{{ __('Check the appliance\'s pin in the app. A pin that the module refuses is marked on that appliance only, and the rest keep working.') }}</dd>
                </div>
            </dl>
        </div>

        <flux:callout variant="warning" icon="exclamation-triangle">
            {{ __('Safety: the module\'s pins are 3.3 V logic signals. Drive every load through a relay, MOSFET or transistor circuit. Mains wiring must be installed by a qualified person in an enclosed, isolated, correctly rated module.') }}
        </flux:callout>
    </div>
</x-layouts::app>
