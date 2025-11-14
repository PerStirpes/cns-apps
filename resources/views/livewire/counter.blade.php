<div class="p-6 bg-white rounded-lg shadow-lg max-w-md mx-auto">
    <h2 class="text-2xl font-bold mb-4">Livewire Counter</h2>

    <div class="text-center mb-6">
        <span class="text-6xl font-bold text-blue-600">{{ $count }}</span>
    </div>

    <div class="flex gap-4 justify-center">
        <button wire:click="decrement" class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600">
            Decrement
        </button>

        <button wire:click="reset" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">
            Reset
        </button>

        <button wire:click="increment" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600">
            Increment
        </button>
    </div>

    <p class="mt-4 text-sm text-gray-600 text-center">
        This is an example Livewire component demonstrating reactive state management.
    </p>
</div>
