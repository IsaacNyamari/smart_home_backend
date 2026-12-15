<?php

use Livewire\Component;

new class extends Component {
    /**
     * @property int $count
     *
     * */
    public $count;
    public function increment() {
      $this->count ++;
    }
};
?>

<div class="w-full content-center">
    <p>{{ $this->count }}</p>
    <button icon='plus' class="cursor-pointer" wire:click='increment'>add</button>
</div>
