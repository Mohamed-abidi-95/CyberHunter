<?php

namespace DataOPS\Core;

use Illuminate\Database\Capsule\Manager as Capsule;

class Database
{
    private Capsule $capsule;

    public function __construct(array $config)
    {
        $this->capsule = new Capsule;
        $this->capsule->addConnection($config);
        $this->capsule->setAsGlobal();
        $this->capsule->bootEloquent();
    }

    public function getConnection()
    {
        return $this->capsule->getConnection();
    }

    public function createSchema(): void
    {
        $schema = $this->capsule->schema();

        // Table des fichiers uploadés
        if (!$schema->hasTable('uploaded_files')) {
            $schema->create('uploaded_files', function ($table) {
                $table->id();
                $table->string('filename');
                $table->string('original_name');
                $table->string('file_path');
                $table->bigInteger('file_size');
                $table->string('mime_type');
                $table->string('file_hash')->unique();
                $table->enum('status', ['uploaded', 'parsing', 'parsed', 'enriching', 'enriched', 'error']);
                $table->json('metadata')->nullable();
                $table->integer('total_lines')->default(0);
                $table->integer('parsed_lines')->default(0);
                $table->integer('error_lines')->default(0);
                $table->timestamps();

                $table->index(['status']);
                $table->index(['created_at']);
            });
        }

        // Table des logs parsés
        if (!$schema->hasTable('parsed_logs')) {
            $schema->create('parsed_logs', function ($table) {
                $table->id();
                $table->unsignedBigInteger('file_id');
                $table->timestamp('timestamp');
                $table->ipAddress('src_ip')->nullable();
                $table->ipAddress('dst_ip')->nullable();
                $table->unsignedInteger('src_port')->nullable();
                $table->unsignedInteger('dst_port')->nullable();
                $table->string('protocol', 10)->nullable();
                $table->string('signature', 500)->nullable();
                $table->string('alert_name', 500)->nullable();
                $table->string('classification', 255)->nullable();
                $table->enum('severity', ['low', 'medium', 'high', 'critical'])->nullable();
                $table->enum('action', ['allowed', 'blocked', 'detected', 'dropped'])->nullable();
                $table->unsignedBigInteger('bytes')->nullable();
                $table->unsignedBigInteger('packets')->nullable();
                $table->unsignedInteger('duration')->nullable();
                $table->string('session_id', 100)->nullable();
                $table->string('http_method', 10)->nullable();
                $table->string('http_host', 255)->nullable();
                $table->text('url')->nullable();
                $table->text('user_agent')->nullable();
                $table->string('tls_cert_cn', 255)->nullable();
                $table->string('dns_query', 255)->nullable();
                $table->string('domain', 255)->nullable();
                $table->string('hostname', 255)->nullable();
                $table->string('service', 100)->nullable();
                $table->string('process', 255)->nullable();
                $table->text('raw_message');
                $table->string('alert_id', 100)->nullable();
                $table->json('enrichment_data')->nullable();
                $table->timestamps();

                $table->foreign('file_id')->references('id')->on('uploaded_files')->onDelete('cascade');
                $table->index(['file_id']);
                $table->index(['timestamp']);
                $table->index(['src_ip']);
                $table->index(['dst_ip']);
                $table->index(['severity']);
                $table->index(['action']);
                $table->index(['signature']);
            });
        }

        // Table d'enrichissement GeoIP
        if (!$schema->hasTable('geoip_enrichment')) {
            $schema->create('geoip_enrichment', function ($table) {
                $table->id();
                $table->ipAddress('ip_address')->unique();
                $table->string('country_code', 2)->nullable();
                $table->string('country_name', 100)->nullable();
                $table->string('region', 100)->nullable();
                $table->string('city', 100)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('timezone', 50)->nullable();
                $table->string('asn', 20)->nullable();
                $table->string('org', 255)->nullable();
                $table->timestamp('cached_at');
                $table->timestamps();

                $table->index(['ip_address']);
                $table->index(['country_code']);
                $table->index(['cached_at']);
            });
        }

        // Table de réputation IP
        if (!$schema->hasTable('ip_reputation')) {
            $schema->create('ip_reputation', function ($table) {
                $table->id();
                $table->ipAddress('ip_address')->unique();
                $table->enum('reputation', ['clean', 'suspicious', 'malicious'])->default('clean');
                $table->integer('abuse_score')->default(0);
                $table->json('threat_types')->nullable();
                $table->string('source', 50); // virustotal, abuseipdb, etc.
                $table->timestamp('last_checked');
                $table->timestamps();

                $table->index(['ip_address']);
                $table->index(['reputation']);
                $table->index(['last_checked']);
            });
        }

        // Table de mapping MITRE ATT&CK
        if (!$schema->hasTable('mitre_mapping')) {
            $schema->create('mitre_mapping', function ($table) {
                $table->id();
                $table->string('signature', 500);
                $table->string('mitre_technique', 10);
                $table->string('mitre_tactic', 50);
                $table->string('technique_name', 255);
                $table->string('tactic_name', 100);
                $table->text('description')->nullable();
                $table->timestamps();

                $table->index(['signature']);
                $table->index(['mitre_technique']);
                $table->index(['mitre_tactic']);
            });
        }
    }
}
