<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 leading-tight">
            {{ 'Profile Settings' }} 
        </h2>
    </x-slot>

    <div class="space-y-8">
        
        <div class="max-w-4xl mx-auto">
            <div class="max-w-4xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="max-w-4xl mx-auto">
            <div class="max-w-4xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="max-w-4xl mx-auto">
            <div class="max-w-4xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>