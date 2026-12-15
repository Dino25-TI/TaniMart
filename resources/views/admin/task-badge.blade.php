@if(($adminTaskCounts[$task] ?? 0) > 0)
    <span class="admin-task-badge" aria-label="{{ $adminTaskCounts[$task] }} belum selesai">{{ $adminTaskCounts[$task] }}</span>
@endif
