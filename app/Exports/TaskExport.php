<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TaskExport implements FromCollection, WithHeadings
{
    protected $tasks;

    public function __construct($tasks)
    {
        $this->tasks = $tasks;
    }

    public function collection()
    {
        // row data 
        $rows = $this->tasks->map(function ($task, $index) {
            return [
                'No'            => $index + 1,
                'Title'         => $task->title,
                'Assignee'      => $task->assignee ?? '-',
                'Status'        => $task->status,
                'Priority'      => $task->priority,
                'Due Date'      => $task->due_date,
                'Time Tracked'  => $task->time_tracked === 0 ? '0' : (string) $task->time_tracked, // 0 diubah menjadi string agar saat di-export ke Excel tidak terbaca null dan tetap muncul di dalam Excel.
            ];
        });

        // summary row
        $rows->push([
            'No'            => 'TOTAL',
            'Title'         => '',
            'Assignee'      => '',
            'Status'        => '',
            'Priority'      => '',
            'Due Date'      => $this->tasks->count() . ' todos',
            'Time Tracked'  => $this->tasks->sum('time_tracked'),
        ]);

        return $rows;
    }

    // header kolom excel
    public function headings(): array
    {
        return [
            'No',
            'Title',
            'Assignee',
            'Status',
            'Priority',
            'Due Date',
            'Time Tracked (jam)',
        ];
    }
}
