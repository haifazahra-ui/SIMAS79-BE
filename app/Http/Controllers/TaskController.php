<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Http\Requests\TaskRequest;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index()
    {
        // Ambil semua task
        return response()->json(Task::all());
    }

    public function store(TaskRequest $request)
    {
        $data = $request->validated();

        // Jika is_done tidak dikirim, set default false
        if (!array_key_exists('is_done', $data)) {
            $data['is_done'] = false;
        }

        $task = Task::create($data);
        return response()->json($task, 201);
    }

    public function show(Task $task)
    {
        return response()->json($task);
    }

    public function update(TaskRequest $request, Task $task)
    {
        $task->update($request->validated());
        return response()->json($task);
    }

    public function destroy(Task $task)
    {
        $task->delete();
        return response()->json(null, 204);
    }
}