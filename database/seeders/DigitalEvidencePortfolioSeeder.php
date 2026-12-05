<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Laboratory;
use App\Models\Lms\LmsCompetency;
use App\Models\Portfolio\PortfolioCollection;
use App\Models\Portfolio\PortfolioCollectionItem;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Seeder;

class DigitalEvidencePortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $trainee = Trainee::first();
        $instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->first();
        $course = Course::first();
        $lab = Laboratory::where('lab_code', 'LAB-26')->first() ?? Laboratory::first();
        $competencies = LmsCompetency::orderBy('id')->take(3)->get();

        if (! $trainee) {
            return;
        }

        $samples = [
            [
                'uid' => 'DEP-2026-SEED01',
                'category' => 'topology_snapshot',
                'title' => 'Segmented Enterprise Network Topology & Firewall Boundary Snapshot',
                'desc' => 'Verified virtual network topology isolating DMZ web servers from internal ledger database subnet using stateful allowlists.',
                'source' => 'LAB-02',
                'status' => 'approved',
                'comp' => $competencies[0]->id ?? null,
                'payload' => ['nodes' => 6, 'dmz_isolated' => true, 'cidr' => '192.0.2.0/24'],
            ],
            [
                'uid' => 'DEP-2026-SEED02',
                'category' => 'nmap_discovery',
                'title' => 'Authorized RFC 5737 Virtual Subnet Nmap Service Inventory',
                'desc' => 'Simulated Nmap TCP service discovery confirming only hardened HTTPS (443) and internal SSH management ports are reachable.',
                'source' => 'LAB-01',
                'status' => 'approved',
                'comp' => $competencies[0]->id ?? null,
                'payload' => ['target' => '192.0.2.10', 'open_ports' => [443], 'closed_ports' => [23, 21, 3389]],
            ],
            [
                'uid' => 'DEP-2026-SEED03',
                'category' => 'cyberchef_recipe',
                'title' => 'CyberChef Base64 & SHA-256 Artifact Verification Recipe',
                'desc' => 'Deterministic two-stage CyberChef decoding pipeline with SHA-256 verification digest.',
                'source' => 'CC-02',
                'status' => 'approved',
                'comp' => $competencies[1]->id ?? ($competencies[0]->id ?? null),
                'payload' => ['recipe' => ['from_base64', 'sha256'], 'verified_digest' => true],
            ],
            [
                'uid' => 'DEP-2026-SEED04',
                'category' => 'chain_of_custody',
                'title' => 'Digital Forensics Chain-of-Custody Form — Memory Image Drill',
                'desc' => 'Completed synthetic chain-of-custody log documenting read-only SHA-256 image acquisition and analyst handoff.',
                'source' => 'LAB-44',
                'status' => 'submitted',
                'comp' => $competencies[2]->id ?? ($competencies[0]->id ?? null),
                'payload' => ['acquisition_mode' => 'read_only_simulated', 'original_hash_preserved' => true],
            ],
        ];

        $recordIds = [];
        foreach ($samples as $s) {
            $rec = PortfolioEvidenceRecord::updateOrCreate(
                ['evidence_uid' => $s['uid']],
                [
                    'trainee_id' => $trainee->id,
                    'version_number' => 1,
                    'is_latest_version' => true,
                    'evidence_category' => $s['category'],
                    'title' => $s['title'],
                    'description' => $s['desc'],
                    'source_activity' => $s['source'],
                    'activity_version' => '1.0',
                    'course_id' => $course?->id,
                    'laboratory_id' => $lab?->id,
                    'competency_id' => $s['comp'],
                    'artifact_payload_json' => $s['payload'],
                    'integrity_hash' => hash('sha256', (string) json_encode($s['payload'])),
                    'assessment_status' => $s['status'],
                    'instructor_comments' => $s['status'] === 'approved' ? 'Verified practical artifact meeting institutional competency standards.' : null,
                    'reviewed_by' => $s['status'] === 'approved' ? $instructor?->id : null,
                    'reviewed_at' => $s['status'] === 'approved' ? now() : null,
                    'access_restriction' => 'trainee_and_staff',
                    'submitted_at' => now()->subDays(2),
                ]
            );
            $recordIds[] = $rec->id;
        }

        $collection = PortfolioCollection::updateOrCreate(
            ['collection_uid' => 'COL-CYB-CORE-01'],
            [
                'trainee_id' => $trainee->id,
                'title' => 'Cybersecurity Practitioner Practical Evidence Binder',
                'description' => 'Curated collection of verified laboratory topologies, Nmap scans, CyberChef outputs, and forensic chain-of-custody forms.',
                'access_restriction' => 'trainee_and_staff',
            ]
        );

        foreach ($recordIds as $idx => $rid) {
            PortfolioCollectionItem::firstOrCreate(
                ['portfolio_collection_id' => $collection->id, 'portfolio_evidence_record_id' => $rid],
                ['sort_order' => $idx + 1]
            );
        }
    }
}
