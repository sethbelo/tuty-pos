<?php

namespace App\Livewire\Manager;

use App\Models\Category;
use Flux\Flux;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Catégories')]
class Categories extends Component
{
    public const COLORS = ['orange', 'amber', 'lime', 'green', 'emerald', 'teal', 'sky', 'blue', 'indigo', 'violet', 'purple', 'pink', 'rose', 'red', 'zinc'];

    public ?int $editingId = null;

    public string $name = '';

    public string $color = 'orange';

    public int $position = 0;

    public bool $sends_to_kitchen = false;

    public function create(): void
    {
        $this->reset('editingId', 'name', 'color', 'position', 'sends_to_kitchen');
        $this->position = (int) Category::max('position') + 1;
        Flux::modal('category')->show();
    }

    public function edit(int $id): void
    {
        $c = Category::findOrFail($id);
        $this->fill(['editingId' => $c->id, 'name' => $c->name, 'color' => $c->color, 'position' => $c->position, 'sends_to_kitchen' => $c->sends_to_kitchen]);
        Flux::modal('category')->show();
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['required', 'in:'.implode(',', self::COLORS)],
            'position' => ['integer', 'min:0'],
            'sends_to_kitchen' => ['boolean'],
        ], [], ['name' => 'nom', 'color' => 'couleur']);

        $this->editingId ? Category::findOrFail($this->editingId)->update($data) : Category::create($data);
        Flux::modal('category')->close();
        Flux::toast('Catégorie enregistrée.', variant: 'success');
    }

    public function delete(int $id): void
    {
        Category::findOrFail($id)->delete();
        Flux::toast('Catégorie supprimée. Ses produits sont conservés sans catégorie.');
    }

    public function render()
    {
        return view('livewire.manager.categories', [
            'categories' => Category::withCount('products')->orderBy('position')->orderBy('name')->get(),
            'colors' => self::COLORS,
        ]);
    }
}
