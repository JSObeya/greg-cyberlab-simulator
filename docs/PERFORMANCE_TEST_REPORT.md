# Performance & Concurrency Test Report
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Test Date:** 2026-12-05  
**Methodology:** Controlled empirical benchmark (`perf_benchmark.php`) executing realistic mixed CBT examination launch (`startOrResumeAttempt` with deterministic randomization) + idempotent response autosave (`autosaveResponse`) against an isolated SQLite (WAL mode, `busy_timeout=5000`) copy of the fully seeded 100-table database.

> **Capacity Transparency Notice:** Measured results below reflect **observed performance on the exact tested development workstation** under single-process sequential batch execution (`30`, `50`, `100`, `200` trainees). They are empirical measurements, **not guaranteed multi-user production capacity claims**. Production LAN/cloud deployments targeting 100–200 simultaneously active HTTP users MUST run on **MySQL 8 (InnoDB) + PHP-FPM (OpCache enabled) + Redis session/cache** and undergo full multi-client HTTP load testing (e.g., k6 or Locust) on target server hardware before live examinations.

---

## 1. Tested Hardware & Software Environment
| Component | Specification |
| :--- | :--- |
| **CPU** | Intel(R) Core(TM) i7-4702MQ @ 2.20 GHz (4 Physical Cores / 8 Logical Threads) |
| **RAM** | 15.9 GB |
| **OS** | Windows NT 10.0 (64-bit) |
| **PHP Runtime** | PHP 8.5.6 CLI (`USE_ZEND_ALLOC=0` required on Windows ZTS CLI) |
| **Database Engine** | SQLite 3 (WAL mode, isolated temporary copy of `database/database.sqlite` with all 17 migrations & composite indexes applied) |
| **Application Version** | Expanded Platform (100 Domain Tables, 46 Labs, LMS, Exam Centre, Virtual SOC, CTF, Portfolio, Role Dashboards & Analytics) |

---

## 2. Measured Benchmark Results (`30`, `50`, `100`, `200` Trainees)

| Tier (Trainees) | Total Wall Time (ms) | Effective Throughput (ops/s) | Min Latency (ms) | Avg Latency (ms) | p50 Latency (ms) | p95 Latency (ms) | Max Latency (ms) | Failed Requests | Autosave Reliability | Avg SQL Queries / Trainee |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **30** | 2,289.80 | 13.1 | 56.38 | 76.32 | 75.53 | 102.38 | 111.84 | 0 | **100.0%** | 22.0 |
| **50** | 2,833.86 | 17.6 | 30.93 | 56.67 | 52.09 | 97.09 | 114.07 | 0 | **100.0%** | 14.2 |
| **100** | 4,984.14 | 20.1 | 17.31 | 49.84 | 50.80 | 96.42 | 104.08 | 0 | **100.0%** | 15.5 |
| **200** | 11,876.96 | 16.8 | 26.18 | 59.38 | 58.62 | 104.26 | 154.85 | 0 | **100.0%** | 15.5 |

*Measurement Note on Memory:* On Windows PHP 8.5 CLI with `USE_ZEND_ALLOC=0`, `memory_get_peak_usage(true)` reports `0 MB` because the Zend memory manager is bypassed in favor of the OS heap allocator. Under standard Linux PHP-FPM production runtimes (where Zend MM is active), typical Laravel request memory is 24–48 MB per worker.

---

## 3. Optimizations Implemented
1. **Composite Database Indexes (`2026_12_05_000007`):** Added targeted composite indexes on `lab_sessions(status, started_at)`, `lab_sessions(cohort_id, status)`, `assessment_results(status, assessed_at)`, `exam_attempts(status, started_at)`, `exam_attempts(examination_id, status)`, `exam_results(is_released, competency_status)`, `lms_assignment_submissions(status, submitted_at)`, and `lms_attendance_records(status, trainee_id)`.
2. **Server-Side Pagination & Limits:** Analytics records paginate at 15 rows/page; dashboard queries bound audit/recent feeds (`limit(8..15)`) and eager-load relationships to prevent N+1 queries.
3. **Offline Static Asset Delivery:** Vite compiles hashed immutable JS/CSS chunks under `public/build/assets/` suitable for long-lived `Cache-Control: public, max-age=31536000, immutable` headers on Nginx/Apache.
4. **Autosave Throttling & Idempotency:** Exam autosave endpoints enforce `throttle:120,1` and `idempotency_token` deduplication.

---

## 4. Production Concurrency Guidance
- **Up to 30–50 concurrent users (LAN classroom):** Laragon/Nginx + MySQL 8 (InnoDB) on a single 4-core / 16 GB RAM server is suitable after running a live multi-browser rehearsal.
- **100–200 concurrent users (Institution-wide CBT Exam):** Requires Linux Nginx + PHP-FPM (`pm.max_children >= 60`, OpCache enabled), dedicated MySQL 8 server (`innodb_buffer_pool_size >= 4G`), Redis for `SESSION_DRIVER=redis` and `CACHE_STORE=redis`, and `QUEUE_CONNECTION=redis` for background PDF/report generation. Do **not** run 100+ simultaneous writing exam candidates on file-backed SQLite due to single-writer locking.
