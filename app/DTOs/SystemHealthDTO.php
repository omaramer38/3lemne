<?php

namespace App\DTOs;

class SystemHealthDTO
{
    public string $status;
    public float $cpu;
    public float $redis_memory;
    public float $redis_latency;
    public int $queue_size;
    public float $cache_hit_ratio;
    public int $active_users;
    public ?string $last_warning;
    public bool $redis_enabled;
    public bool $sessions_tracked;

    public function __construct(
        string $status,
        float $cpu,
        float $redis_memory,
        float $redis_latency,
        int $queue_size,
        float $cache_hit_ratio,
        int $active_users,
        ?string $last_warning,
        bool $redis_enabled = false,
        bool $sessions_tracked = true
    ) {
        $this->status = $status;
        $this->cpu = round($cpu, 2);
        $this->redis_memory = round($redis_memory, 2);
        $this->redis_latency = round($redis_latency, 2);
        $this->queue_size = $queue_size;
        $this->cache_hit_ratio = round($cache_hit_ratio, 2);
        $this->active_users = $active_users;
        $this->last_warning = $last_warning;
        $this->redis_enabled = $redis_enabled;
        $this->sessions_tracked = $sessions_tracked;
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'cpu' => $this->cpu,
            'redis_memory' => $this->redis_memory,
            'redis_latency' => $this->redis_latency,
            'queue_size' => $this->queue_size,
            'cache_hit_ratio' => $this->cache_hit_ratio,
            'active_users' => $this->active_users,
            'last_warning' => $this->last_warning,
            'redis_enabled' => $this->redis_enabled,
            'sessions_tracked' => $this->sessions_tracked,
        ];
    }
}
