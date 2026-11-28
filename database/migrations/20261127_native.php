<?php
declare(strict_types=1);
return static function(PDO $db): void {
 $column = static function(string $table,string $name)use($db): ?array {
  $s=$db->prepare('SELECT COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
  $s->execute([$table,$name]);return $s->fetch()?:null;
 };
 $add=static function(string $table,string $name,string $definition)use($db,$column):void {
  if(!$column($table,$name))$db->exec("ALTER TABLE `$table` ADD COLUMN `$name` $definition");
 };
 $keyType=static function(string $table)use($column):string {
  $type=$column($table,'id')['COLUMN_TYPE']??'';
  if(!preg_match('/^(?:tinyint|smallint|mediumint|int|bigint)(?:\(\d+\))?(?: unsigned)?$/i',$type))throw new RuntimeException("Type de clé non pris en charge : $table.id");
  return $type;
 };
 $userType=$keyType('users');$listingType=$keyType('listings');
 foreach(['mot_de_passe','ville','role'] as $name)if(!$column('users',$name))throw new RuntimeException("Schéma users incompatible : $name manque.");
 $add('users','is_demo','TINYINT NOT NULL DEFAULT 0');
 foreach(['description'=>'TEXT NULL','photo'=>'VARCHAR(255) NULL','ville'=>'VARCHAR(100) NULL','adresse'=>'VARCHAR(255) NULL','telephone'=>'VARCHAR(30) NULL','latitude'=>'DECIMAL(10,8) NULL','longitude'=>'DECIMAL(11,8) NULL','motif'=>'TEXT NULL'] as $name=>$type)$add('business_profiles',$name,$type);
 $db->exec("ALTER TABLE business_profiles MODIFY type_commerce VARCHAR(40) NOT NULL, MODIFY siret VARCHAR(100) NOT NULL");
 foreach(['prix'=>'DECIMAL(8,2) NOT NULL DEFAULT 0','type_offre'=>"VARCHAR(40) NOT NULL DEFAULT 'don_gratuit'",'image'=>"VARCHAR(255) NOT NULL DEFAULT 'assets/images/illustrations/community.svg'",'date_preparation'=>'DATE NULL','disponible_debut'=>'DATETIME NULL','disponible_fin'=>'DATETIME NULL','published_at'=>'DATETIME NULL','validation_manuelle'=>'TINYINT NOT NULL DEFAULT 0'] as $name=>$type)$add('listings',$name,$type);
 $db->exec('ALTER TABLE listings MODIFY titre VARCHAR(190) NOT NULL, MODIFY conditions_conservation TEXT NULL');
 $db->exec("UPDATE listings SET disponible_debut=COALESCE(disponible_debut,date_creation), disponible_fin=COALESCE(disponible_fin,retrait_fin), published_at=COALESCE(published_at,IF(statut<>'brouillon',date_creation,NULL)) WHERE disponible_debut IS NULL OR disponible_fin IS NULL");
 foreach(['retrait_debut'=>'DATETIME NULL','retrait_fin'=>'DATETIME NULL','adresse_retrait'=>'VARCHAR(255) NULL','instructions_retrait'=>'TEXT NULL','prix_unitaire'=>'DECIMAL(8,2) NOT NULL DEFAULT 0','montant_total'=>'DECIMAL(10,2) NOT NULL DEFAULT 0','mode_paiement'=>"VARCHAR(30) NOT NULL DEFAULT 'a_la_recuperation'",'unite'=>"VARCHAR(20) NOT NULL DEFAULT 'portions'",'cash_received_at'=>'DATETIME NULL','updated_at'=>'DATETIME NULL'] as $name=>$type)$add('reservations',$name,$type);
 // Le code natif reste unique et limité à six caractères ; NULL désigne une demande en attente.
 $db->exec("ALTER TABLE reservations MODIFY code_retrait VARCHAR(6) NULL, MODIFY statut ENUM('en_attente','confirmee','retiree','annulee','absence','expiree','refusee') NOT NULL DEFAULT 'en_attente'");
 $db->exec("UPDATE reservations r JOIN listings l ON l.id=r.listing_id SET r.retrait_debut=l.retrait_debut,r.retrait_fin=l.retrait_fin,r.adresse_retrait=l.adresse,r.instructions_retrait=l.instructions_retrait,r.unite=l.unite WHERE r.retrait_fin IS NULL");
 $add('reservation_history','actor_id',"$userType NULL");
 $db->exec('ALTER TABLE reservation_history MODIFY ancien_statut VARCHAR(50) NULL, MODIFY commentaire VARCHAR(500) NULL');
 $fk=$db->query("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='reservation_history' AND COLUMN_NAME='actor_id' AND REFERENCED_TABLE_NAME='users'")->fetchColumn();
 if(!$fk)$db->exec('ALTER TABLE reservation_history ADD CONSTRAINT fs_history_actor_fk FOREIGN KEY(actor_id) REFERENCES users(id)');
 $add('reviews','conformite','TINYINT NULL');
 $db->exec('ALTER TABLE reviews MODIFY commentaire VARCHAR(2000) NULL');
 $duplicates=(int)$db->query('SELECT COUNT(*) FROM (SELECT reservation_id,auteur_id FROM reviews GROUP BY reservation_id,auteur_id HAVING COUNT(*)>1) duplicates')->fetchColumn();
 if($duplicates)throw new RuntimeException('Des avis multiples existent pour un même auteur et retrait ; aucune donnée supprimée. Résoudre ces doublons avant de reprendre.');
 $index=$db->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='reviews' AND INDEX_NAME='fs_review_reservation_author'")->fetchColumn();
 if(!$index)$db->exec('ALTER TABLE reviews ADD UNIQUE KEY fs_review_reservation_author(reservation_id,auteur_id)');
 $db->exec("ALTER TABLE notifications MODIFY type VARCHAR(50) NOT NULL DEFAULT 'info'");
 $db->exec("ALTER TABLE contact_messages MODIFY user_id $userType NULL, MODIFY categorie VARCHAR(30) NOT NULL DEFAULT 'assistance'");
 $db->exec("CREATE TABLE IF NOT EXISTS listing_views (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,listing_id $listingType NOT NULL,viewer_key CHAR(64) NOT NULL,
 jour DATE NOT NULL,beneficiaire TINYINT NOT NULL DEFAULT 0,UNIQUE KEY view_daily(listing_id,viewer_key,jour),
 CONSTRAINT fs_view_listing_fk FOREIGN KEY(listing_id) REFERENCES listings(id)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 $db->exec("CREATE TABLE IF NOT EXISTS verification_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,donor_id $userType NOT NULL,admin_id $userType NOT NULL,
 decision VARCHAR(20) NOT NULL,motif VARCHAR(500) NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fs_verification_donor_fk FOREIGN KEY(donor_id) REFERENCES users(id),
 CONSTRAINT fs_verification_admin_fk FOREIGN KEY(admin_id) REFERENCES users(id)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 $views=require __DIR__.'/20261127_native_views.php';
 foreach($views as $name=>$select){
  $s=$db->prepare('SELECT TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$s->execute([$name]);
  if(($kind=$s->fetchColumn())&&$kind!=='VIEW')throw new RuntimeException("Objet $name déjà présent comme table : conservé sans remplacement.");
  $db->exec("CREATE OR REPLACE SQL SECURITY INVOKER VIEW `$name` AS $select");
 }
};
