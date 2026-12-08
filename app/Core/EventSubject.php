<?php

abstract class EventSubject
{
    private $observers = [];

    public function attachObserver($observer)
    {
        if (!is_object($observer) && !is_callable($observer)) {
            throw new InvalidArgumentException('The observer must be an object or callable.');
        }

        if (!in_array($observer, $this->observers, true)) {
            $this->observers[] = $observer;
        }

        return $this;
    }

    public function detachObserver($observer)
    {
        foreach ($this->observers as $index => $registered) {
            if ($registered === $observer) {
                unset($this->observers[$index]);
            }
        }

        $this->observers = array_values($this->observers);

        return $this;
    }

    protected function notifyObservers(array $event)
    {
        foreach ($this->observers as $observer) {
            try {
                if ($observer instanceof ObserverInterface) {
                    $observer->update($event);
                } elseif (is_object($observer) && method_exists($observer, 'onMaintenanceEvent')) {
                    $observer->onMaintenanceEvent($event);
                } elseif (is_object($observer) && method_exists($observer, 'onFacilityEvent')) {
                    $observer->onFacilityEvent($event);
                } elseif (is_callable($observer)) {
                    $observer($event);
                }
            } catch (Throwable $e) {
                $eventType = isset($event['type']) ? $event['type'] : 'unknown';
                error_log('Event observer failed for ' . $eventType . ': ' . $e->getMessage());
            }
        }
    }
}
