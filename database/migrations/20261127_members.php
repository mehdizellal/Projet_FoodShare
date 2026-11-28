<?php
declare(strict_types=1);
return static function(PDO $db): void {
 $add = static function(string $table,string $column,string $definition) use($db): void {
  $s=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
  $s->execute([$table,$column]);
  if (!(int)$s->fetchColumn()) $db->exec("ALTER TABLE $table ADD COLUMN $column $definition");
 };
 $add('users','statut',"VARCHAR(20) NOT NULL DEFAULT 'actif'");
 $add('users','is_demo',"TINYINT NOT NULL DEFAULT 0");
 foreach(['photo'=>'VARCHAR(255) NULL','preferences'=>'TEXT NULL','allergenes'=>'TEXT NULL'] as $k=>$v)$add('user_profiles',$k,$v);
 $db->exec("ALTER TABLE offres MODIFY statut VARCHAR(20) NOT NULL DEFAULT 'active', MODIFY latitude DECIMAL(9,6) NULL, MODIFY longitude DECIMAL(9,6) NULL");
 $db->exec("ALTER TABLE commandes MODIFY statut VARCHAR(20) NOT NULL DEFAULT 'confirmee'");
 foreach([
  'quantite_totale'=>'INT UNSIGNED NOT NULL DEFAULT 1','unite'=>"VARCHAR(20) NOT NULL DEFAULT 'portions'",
  'max_reservations'=>'INT UNSIGNED NULL','date_preparation'=>'DATE NULL','date_limite'=>'DATETIME NULL',
  'disponible_debut'=>'DATETIME NULL','disponible_fin'=>'DATETIME NULL','retrait_debut'=>'DATETIME NULL','retrait_fin'=>'DATETIME NULL',
  'adresse'=>'VARCHAR(255) NULL','regime'=>'VARCHAR(100) NULL','conservation'=>'TEXT NULL','instructions'=>'TEXT NULL',
  'conformite'=>'TINYINT NOT NULL DEFAULT 0','published_at'=>'DATETIME NULL',
  'type_offre'=>"VARCHAR(40) NOT NULL DEFAULT 'don_gratuit'",'validation_manuelle'=>'TINYINT NOT NULL DEFAULT 0'
 ] as $k=>$v)$add('offres',$k,$v);
 // Renseigne uniquement les anciennes valeurs dérivables ; aucune identité/GPS inventée.
 $db->exec("UPDATE offres SET quantite_totale=quantite_disponible+(SELECT COALESCE(SUM(c.quantite),0) FROM commandes c WHERE c.offre_id=offres.id AND c.statut IN ('en_attente','confirmee','recuperee')), date_limite=TIMESTAMP(date_disponibilite,heure_fin), disponible_debut=created_at, disponible_fin=TIMESTAMP(date_disponibilite,heure_fin), retrait_debut=TIMESTAMP(date_disponibilite,heure_debut), retrait_fin=TIMESTAMP(date_disponibilite,heure_fin), published_at=created_at WHERE date_limite IS NULL");
 foreach([
  'code_retrait'=>'VARCHAR(32) NULL','retrait_debut'=>'DATETIME NULL','retrait_fin'=>'DATETIME NULL',
  'adresse_retrait'=>'VARCHAR(255) NULL','instructions_retrait'=>'TEXT NULL','prix_unitaire'=>'DECIMAL(8,2) NOT NULL DEFAULT 0',
  'unite'=>"VARCHAR(20) NOT NULL DEFAULT 'portions'",'retiree_at'=>'DATETIME NULL',
  'cash_received_at'=>'DATETIME NULL','updated_at'=>'DATETIME NULL'
 ] as $k=>$v)$add('commandes',$k,$v);
 $db->exec("UPDATE commandes c JOIN offres o ON o.id=c.offre_id SET c.retrait_debut=o.retrait_debut,c.retrait_fin=o.retrait_fin,c.adresse_retrait=o.adresse,c.instructions_retrait=o.instructions,c.prix_unitaire=o.prix WHERE c.retrait_fin IS NULL");
 $index=$db->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='commandes' AND INDEX_NAME='code_retrait_unique'")->fetchColumn();
 if (!$index)$db->exec('ALTER TABLE commandes ADD UNIQUE KEY code_retrait_unique(code_retrait)');
 $sql=file_get_contents(__DIR__.'/20261127_members.sql');
 foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$db->exec($statement);
 $cats=['Fruits & légumes'=>'fruits-legumes','Boulangerie'=>'boulangerie','Produits laitiers'=>'produits-laitiers','Plats préparés'=>'plats-prepares','Boissons'=>'boissons','Conserves'=>'conserves','Produits secs'=>'produits-secs','Autres'=>'autres'];
 $s=$db->prepare('INSERT INTO categories(nom,slug) SELECT ?,? WHERE NOT EXISTS(SELECT 1 FROM categories WHERE slug=?)');
 foreach($cats as $nom=>$slug)$s->execute([$nom,$slug,$slug]);
 $s=$db->prepare('INSERT INTO allergens(nom) SELECT ? WHERE NOT EXISTS(SELECT 1 FROM allergens WHERE nom=?)');
 foreach(['Gluten','Crustacés','Œufs','Poissons','Arachides','Soja','Lait','Fruits à coque','Céleri','Moutarde','Sésame','Sulfites','Lupin','Mollusques'] as $name)$s->execute([$name,$name]);
};
