<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Categorías y subcategorías (RF02). */
class CategoryController extends Controller
{
    private const MENSAJES = ['name.unique' => 'Ya existe una categoría con ese nombre.'];

    public function index(): JsonResponse
    {
        return response()->json(
            Category::with('parent:id,name')->withCount('products', 'children')->orderBy('name')->get()
        );
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json(
            $category->load('parent:id,name', 'children:id,name,parent_id')->loadCount('products', 'children')
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ], self::MENSAJES);

        return response()->json(Category::create($data), 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', 'unique:categories,name,'.$category->id],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ], self::MENSAJES);

        if (isset($data['parent_id']) && $category->isSelfOrAncestorOf((int) $data['parent_id'])) {
            throw ValidationException::withMessages([
                'parent_id' => 'Una categoría no puede depender de sí misma ni de una de sus subcategorías.',
            ]);
        }

        $category->update($data);

        return response()->json($category);
    }

    // Solo se elimina una categoría vacía: ni sus productos ni sus subcategorías deben quedar sueltos
    public function destroy(Category $category): JsonResponse
    {
        $category->loadCount('products', 'children');

        if ($category->children_count > 0) {
            return response()->json(['message' => 'La categoría tiene subcategorías. Muévelas o elimínalas primero.'], 409);
        }

        if ($category->products_count > 0) {
            return response()->json([
                'message' => "La categoría tiene {$category->products_count} producto(s), activos o inactivos. Cámbialos de categoría primero.",
            ], 409);
        }

        $category->delete();

        return response()->json(['message' => 'Categoría eliminada']);
    }
}
