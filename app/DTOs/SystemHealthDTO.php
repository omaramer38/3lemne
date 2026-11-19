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

    public function __construct(
        string $status,
        float $cpu,
        float $redis_memory,
        float $redis_latency,
        int $queue_size,
        float $cache_hit_ratio,
        int $active_users,
        ?string $last_warning
    ) {
        $this->status = $status;
        $this->cpu = $cpu;
        $this->redis_memory = $redis_memory;
        $this->redis_latency = $redis_latency;
        $this->queue_size = $queue_size;
        $this->cache_hit_ratio = $cache_hit_ratio;
        $this->active_users = $active_users;
        $this->last_warning = $last_warning;
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'cpu' => round($this->cpu, 2),
            'redis_memory' => round($this->redis_memory, 2),
            'redis_latency' => round($this->redis_latency, 2),
            'queue_size' => $this->queue_size,
            'cache_hit_ratio' => round($this->cache_hit_ratio, 2),
            'active_users' => $this->active_users,
            'last_warning' => $this->last_warning,
        ];
    }
}
