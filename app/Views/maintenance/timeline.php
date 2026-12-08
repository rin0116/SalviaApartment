<?php
$currentStatus = $timeline['current'] ?? 'Pending';
$progressIndex = (int) ($timeline['index'] ?? 0);
$steps = $timeline['steps'] ?? [];
$history = $timeline['history'] ?? [];
$slug = static function ($value) {
    return strtolower(str_replace(' ', '-', (string) $value));
};
?>
<div class="mt-timeline">
    <div class="mt-steps" role="list" aria-label="Maintenance progress">
        <?php foreach ($steps as $i => $step): ?>
            <?php $state = $i < $progressIndex ? 'is-done' : ($i === $progressIndex ? 'is-active' : 'is-pending'); ?>
            <div class="mt-step <?php echo $state; ?>" role="listitem">
                <span class="mt-dot"><?php echo (int) ($i + 1); ?></span>
                <span class="mt-step-label"><?php echo Response::e($step); ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <ol class="mt-history">
        <?php if (empty($history)): ?>
            <li class="mt-entry">
                <div class="mt-entry-head">
                    <span class="mt-badge mt-badge-<?php echo Response::e($slug($currentStatus)); ?>"><?php echo Response::e($currentStatus); ?></span>
                    <strong>No status history yet</strong>
                </div>
            </li>
        <?php else: ?>
            <?php foreach ($history as $entry): ?>
                <?php
                $eventType = $entry['event_type'] ?? 'status';
                $fromStatus = $entry['from_status'];
                $toStatus = (string) $entry['to_status'];

                if ($eventType === 'assignment') {
                    $title = 'Staff assignment';
                } elseif ($eventType === 'remark') {
                    $title = 'Progress note';
                } elseif ($fromStatus === null || $fromStatus === '') {
                    $title = 'Submitted as ' . $toStatus;
                } else {
                    $title = 'Status changed from ' . $fromStatus . ' to ' . $toStatus;
                }
                ?>
                <li class="mt-entry mt-entry-<?php echo Response::e($slug($eventType)); ?>">
                    <div class="mt-entry-head">
                        <span class="mt-badge mt-badge-<?php echo Response::e($slug($toStatus)); ?>"><?php echo Response::e($toStatus); ?></span>
                        <strong><?php echo Response::e($title); ?></strong>
                        <time class="mt-time"><?php echo Response::e($entry['created_at']); ?></time>
                    </div>
                    <?php if (!empty($entry['remarks'])): ?>
                        <p class="mt-remarks"><?php echo Response::e($entry['remarks']); ?></p>
                    <?php endif; ?>
                    <span class="mt-actor">By <?php echo Response::e(!empty($entry['changed_by_name']) ? $entry['changed_by_name'] : 'System'); ?></span>
                </li>
            <?php endforeach; ?>
        <?php endif; ?>
    </ol>
</div>
