<?php

namespace Database\Seeders;

use Database\Seeders\Labs\BasicNetworkingLabsSeeder;
use Database\Seeders\Labs\Lab26DnsSecuritySeeder;
use Database\Seeders\Labs\Lab27ArpSecuritySeeder;
use Database\Seeders\Labs\Lab28DhcpSecuritySeeder;
use Database\Seeders\Labs\Lab29TcpIpTroubleshootingSeeder;
use Database\Seeders\Labs\Lab30WebAppSecuritySeeder;
use Database\Seeders\Labs\Lab31SqlInjectionSeeder;
use Database\Seeders\Labs\Lab32XssDefenseSeeder;
use Database\Seeders\Labs\Lab33SessionCookieSeeder;
use Database\Seeders\Labs\Lab34ApiSecuritySeeder;
use Database\Seeders\Labs\Lab35RbacLeastPrivilegeSeeder;
use Database\Seeders\Labs\Lab36LinuxPermissionsSeeder;
use Database\Seeders\Labs\Lab37WindowsGpoSeeder;
use Database\Seeders\Labs\Lab38ActiveDirectorySeeder;
use Database\Seeders\Labs\Lab39PkiCertificatesSeeder;
use Database\Seeders\Labs\Lab40VpnRemoteAccessSeeder;
use Database\Seeders\Labs\Lab41EmailAuthSpfDkimDmarcSeeder;
use Database\Seeders\Labs\Lab42ThreatIntelIocSeeder;
use Database\Seeders\Labs\Lab43MitreAttackMappingSeeder;
use Database\Seeders\Labs\Lab44MemoryForensicsSeeder;
use Database\Seeders\Labs\Lab45FileMetadataForensicsSeeder;
use Database\Seeders\Labs\Lab46SteganographyDetectionSeeder;
use Database\Seeders\Labs\Lab47CloudSecuritySeeder;
use Database\Seeders\Labs\Lab48ContainerSecuritySeeder;
use Database\Seeders\Labs\Lab49AiCybersecuritySeeder;
use Database\Seeders\Labs\Lab50GrcAuditComplianceSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndUserSeeder::class,
            LabComponentSeeder::class,
            LaboratoryCurriculumSeeder::class,
            BasicNetworkingLabsSeeder::class,
            Lab26DnsSecuritySeeder::class,
            Lab27ArpSecuritySeeder::class,
            Lab28DhcpSecuritySeeder::class,
            Lab29TcpIpTroubleshootingSeeder::class,
            Lab30WebAppSecuritySeeder::class,
            Lab31SqlInjectionSeeder::class,
            Lab32XssDefenseSeeder::class,
            Lab33SessionCookieSeeder::class,
            Lab34ApiSecuritySeeder::class,
            Lab35RbacLeastPrivilegeSeeder::class,
            Lab36LinuxPermissionsSeeder::class,
            Lab37WindowsGpoSeeder::class,
            Lab38ActiveDirectorySeeder::class,
            Lab39PkiCertificatesSeeder::class,
            Lab40VpnRemoteAccessSeeder::class,
            Lab41EmailAuthSpfDkimDmarcSeeder::class,
            Lab42ThreatIntelIocSeeder::class,
            Lab43MitreAttackMappingSeeder::class,
            Lab44MemoryForensicsSeeder::class,
            Lab45FileMetadataForensicsSeeder::class,
            Lab46SteganographyDetectionSeeder::class,
            Lab47CloudSecuritySeeder::class,
            Lab48ContainerSecuritySeeder::class,
            Lab49AiCybersecuritySeeder::class,
            Lab50GrcAuditComplianceSeeder::class,
            CyberChefCurriculumSeeder::class,
            CyberChefMasterSeeder::class,
            LmsSeeder::class,
            ExamCentreSeeder::class,
            VirtualSocSeeder::class,
            CtfChallengesSeeder::class,
            DigitalEvidencePortfolioSeeder::class,
        ]);
    }
}
