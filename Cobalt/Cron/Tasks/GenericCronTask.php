<?php
namespace Cobalt\Cron\Tasks;
use Cobalt\Cron\Tasks\ICronTask;

abstract class GenericCronTask implements ICronTask {
    const FREQ_ONCE_PER_HOUR = 60 * 60;
    const FREQ_ONCE_PER_DAY = self::FREQ_ONCE_PER_HOUR * 24;
    public ?array $taskResult;
    function crontask_setup(?array $taskResult):void {
        $this->taskResult = $taskResult;
    }
}