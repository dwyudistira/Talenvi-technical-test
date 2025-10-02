<?php

namespace App\Http\Controllers;

use App\Exports\TaskExport;
use App\Models\Task;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class TaskController extends Controller
{
    // Ambil semua task dari database
    public function index()
    {
        $data = Task::all();

        if ($data->isEmpty()) {
            return response()->json([
                "message" => "Data tidak tersedia",
                "data" => []
            ]);
        }

        return response()->json([
            "message" => "Data berhasil diambil",
            "data" => $data
        ]);
    }

    // Export task ke file Excel (.xlsx)
    // Bisa difilter berdasarkan title, assignee, status, priority, due_date, dan time_tracked
    public function export(Request $request)
    {
        $query = Task::query();

        // Filter berdasarkan judul (pakai LIKE, jadi bisa partial search)
        if ($request->filled('title')) {
            $query->where('title', 'like', "%{$request->title}%");
        }

        // Filter assignee (bisa lebih dari satu, dipisahkan dengan koma)
        if ($request->filled('assignee')) {
            $assignees = array_map('trim', explode(',', $request->assignee));
            $query->where(function ($q) use ($assignees) {
                foreach ($assignees as $name) {
                    $q->orWhere('assignee', 'like', "%{$name}%");
                }
            });
        }

        // Filter status (bisa banyak nilai sekaligus, ex: open,completed)
        if ($request->filled('status')) {
            $query->whereIn('status', explode(',', $request->status));
        }

        // Filter priority (low, medium, high)
        if ($request->filled('priority')) {
            $query->whereIn('priority', explode(',', $request->priority));
        }

        // Filter tanggal deadline (antara start dan end)
        if ($request->filled('start') && $request->filled('end')) {
            $query->whereBetween('due_date', [$request->start, $request->end]);
        }

        // Filter durasi waktu (antara min dan max)
        if ($request->filled('min') && $request->filled('max')) {
            $query->whereBetween('time_tracked', [$request->min, $request->max]);
        }

        $tasks = $query->get();

        // Download hasil filter dalam bentuk Excel
        return Excel::download(new TaskExport($tasks), 'tasks.xlsx');
    }

    // Tambah task baru ke database
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'assignee' => 'nullable|string|max:255', // boleh kosong
            'due_date' => 'required|date|after_or_equal:today', // tidak boleh tanggal lampau
            'time_tracked' => 'nullable|integer|min:0',
            'status' => 'in:pending,open,in_progress,completed',
            'priority' => 'in:low,medium,high',
        ]);

        Task::create($data);

        return response()->json([
            "message" => "Task berhasil dibuat",
            "data" => $data
        ]);
    }

    // Buat data ringkasan untuk chart (status / priority / assignee)
    public function chart(Request $request)
    {
        $type = $request->query('type');

        switch ($type) {
            case 'status':
                // Hitung jumlah task per status
                $data = Task::selectRaw("
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                ")->first();

                return response()->json(["status_summary" => $data]);

            case 'priority':
                // Hitung jumlah task per prioritas
                $data = Task::selectRaw("
                    SUM(CASE WHEN priority = 'low' THEN 1 ELSE 0 END) as low,
                    SUM(CASE WHEN priority = 'medium' THEN 1 ELSE 0 END) as medium,
                    SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as high
                ")->first();

                return response()->json(["priority_summary" => $data]);

            case 'assignee':
                // Hitung jumlah task per assignee (termasuk task pending & total waktu selesai)
                $tasks = Task::select('assignee')
                    ->selectRaw('COUNT(*) as total_todos')
                    ->selectRaw("SUM(CASE WHEN status IN ('pending','open','in_progress') THEN 1 ELSE 0 END) as total_pending_todos")
                    ->selectRaw("SUM(CASE WHEN status = 'completed' THEN time_tracked ELSE 0 END) as total_timetracked_completed_todos")
                    ->groupBy('assignee')
                    ->get();

                $result = [];
                foreach ($tasks as $task) {
                    // Kalau assignee kosong/null → tampilkan sebagai "Unassigned"
                    $result[$task->assignee ?? 'Unassigned'] = [
                        "total_todos" => $task->total_todos,
                        "total_pending_todos" => $task->total_pending_todos,
                        "total_timetracked_completed_todos" => $task->total_timetracked_completed_todos,
                    ];
                }

                return response()->json(["assignee_summary" => $result]);

            default:
                // Kalau type salah
                return response()->json([
                    "message" => "Invalid chart type (pakai: status, priority, assignee)"
                ], 400);
        }
    }

    // Update task berdasarkan id
    public function update(Request $request, string $id)
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(["message" => "Task tidak ditemukan"], 404);
        }

        // Validasi input
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'assignee' => 'nullable|string|max:255',
            'due_date' => 'sometimes|required|date|after_or_equal:today',
            'time_tracked' => 'nullable|integer|min:0',
            'status' => 'in:pending,open,in_progress,completed',
            'priority' => 'in:low,medium,high',
        ]);

        // Update data ke database
        $task->update($data);

        return response()->json([
            "message" => "Task berhasil diperbarui",
            "data" => $task
        ]);
    }

    // Hapus task dari database
    public function destroy(string $id)
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(["message" => "Task tidak ditemukan"], 404);
        }

        $task->delete();
        return response()->json(["message" => "Task berhasil dihapus"]);
    }
}
