<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

/**
 * FS-DEMO-MAROC-V1 : identités et adresses entièrement fictives.
 * Repères urbains vérifiés le 28/11/2026 (aucun commerce réel à ces points) :
 * Tétouan : https://www.wikidata.org/wiki/Q185157
 * https://whc.unesco.org/fr/list/837/cartes
 * Tanger : https://digital.library.unt.edu/explore/locations/p11923/
 * Photos : visuels existants du projet, sans identité commerciale.
 * Mots de passe publics de démonstration exclusivement.
 */
function fsMarocData(): array {
    $accounts = [
        'tetouan' => ['prenom'=>'Équipe démo','nom'=>'Saveurs de Tétouan','email'=>'saveurs.tetouan.demo@example.com','password'=>'SaveursTetouan!2026','role'=>'donneur_pro','ville'=>'Tétouan','lat'=>35.56966,'lng'=>-5.37581,
            'adresse'=>'Point DÉMO T01, centre de Tétouan — adresse fictive, aucun retrait réel','type'=>'restaurant',
            'description'=>'Restaurant fictif de démonstration proposant des plats marocains et des surplus de fin de journée. Aucun commerce ni don réel.'],
        'tanger' => ['prenom'=>'Équipe démo','nom'=>'Panier Solidaire Tanger','email'=>'panier.tanger.demo@example.com','password'=>'PanierTanger!2026','role'=>'donneur_pro','ville'=>'Tanger','lat'=>35.76727,'lng'=>-5.79975,
            'adresse'=>'Point DÉMO G01, centre de Tanger — adresse fictive, aucun retrait réel','type'=>'boulangerie',
            'description'=>'Commerce alimentaire fictif de démonstration proposant pains, viennoiseries, desserts et paniers solidaires. Aucun commerce ni don réel.'],
        'yassine' => ['prenom'=>'Yassine','nom'=>'Test','email'=>'yassine.demo@example.com','password'=>'YassineDemo!2026','role'=>'beneficiaire','ville'=>'Tétouan','lat'=>35.57600,'lng'=>-5.37580,'adresse'=>'Adresse fictive DÉMO Y01, Tétouan'],
        'salma' => ['prenom'=>'Salma','nom'=>'Test','email'=>'salma.demo@example.com','password'=>'SalmaDemo!2026','role'=>'beneficiaire','ville'=>'Tétouan','lat'=>35.57420,'lng'=>-5.38000,'adresse'=>'Adresse fictive DÉMO S01, Tétouan'],
        'amine' => ['prenom'=>'Amine','nom'=>'Test','email'=>'amine.demo@example.com','password'=>'AmineDemo!2026','role'=>'beneficiaire','ville'=>'Tanger','lat'=>35.76320,'lng'=>-5.80200,'adresse'=>'Adresse fictive DÉMO A01, Tanger'],
    ];
    // key, donor, title, category slug, quantity, unit, status, past days,
    // illustration, allergens (resolved by names, never by hard-coded IDs), description.
    $listings = [
        ['couscous','tetouan','Couscous aux légumes','plats-cuisines',8,'portions','publiee',0,'repas',['Gluten'],'Semoule et légumes de saison, répartis en huit barquettes individuelles.'],
        ['tajine','tetouan','Tajine de poulet','plats-cuisines',6,'portions','publiee',0,'repas',[],'Poulet mijoté aux olives et citron, accompagné de légumes. Confirmation manuelle du donneur.'],
        ['pastilla','tetouan','Pastilla au poulet','plats-cuisines',2,'portions','retiree',92,'repas',['Gluten','Œufs','Arachides & Fruits à coque'],'Deux parts de pastilla au poulet et aux amandes, remises lors du retrait historique.'],
        ['harira','tetouan','Harira marocaine','plats-cuisines',5,'portions','annulee',12,'repas',['Gluten'],'Soupe de tomates, lentilles et pois chiches. Don fictif annulé avant son créneau.'],
        ['sandwich-poulet','tetouan','Sandwichs au poulet','plats-cuisines',7,'pieces','publiee',0,'repas',['Gluten','Œufs'],'Sept sandwichs au poulet, crudités et mayonnaise aux œufs.'],
        ['salades','tetouan','Salades fraîches','plats-cuisines',6,'portions','publiee',0,'legumes',[],'Salades de riz, carottes, concombre et tomates, sans sauce ajoutée.'],
        ['pain-traditionnel','tetouan','Pain traditionnel','boulangerie',4,'pieces','retiree',62,'pains',['Gluten'],'Quatre petits pains marocains au blé, distribués lors du retrait historique.'],
        ['crepes','tetouan','Crêpes marocaines','boulangerie',6,'pieces','retiree',32,'pains',['Gluten','Lait / Lactose'],'Six msemen préparés avec semoule, farine et beurre, distribués au goûter.'],
        ['patisseries','tetouan','Pâtisseries marocaines','boulangerie',8,'pieces','expiree',5,'pains',['Gluten','Œufs','Lait / Lactose','Arachides & Fruits à coque'],'Assortiment de petites pâtisseries aux amandes. Créneau historique dépassé, stock libéré.'],
        ['fruits','tetouan','Panier de fruits de saison','fruits-legumes',6,'kg','publiee',0,'fruits',[],'Pommes, poires et oranges de saison, réparties en lots de un kilogramme.'],
        ['baguettes','tanger','Baguettes fraîches','boulangerie',12,'pieces','publiee',0,'pains',['Gluten'],'Douze baguettes de blé cuites le matin, proposées en fin de journée.'],
        ['croissants','tanger','Croissants','boulangerie',6,'pieces','reservee',0,'pains',['Gluten','Lait / Lactose','Œufs'],'Six croissants au beurre. Le lot entier est réservé pour tester le stock épuisé.'],
        ['pains-complets','tanger','Pains complets','boulangerie',3,'pieces','retiree',64,'pains',['Gluten'],'Trois pains complets riches en céréales, remis lors du retrait historique.'],
        ['mini-pizzas','tanger','Mini-pizzas','plats-cuisines',8,'pieces','annulee',9,'repas',['Gluten','Lait / Lactose'],'Mini-pizzas tomate et fromage. Distribution fictive annulée avant le retrait.'],
        ['muffins','tanger','Muffins','boulangerie',10,'pieces','publiee',0,'pains',['Gluten','Lait / Lactose','Œufs'],'Dix muffins nature et cacao, dans des sachets individuels.'],
        ['sandwichs','tanger','Sandwichs végétariens','plats-cuisines',8,'pieces','publiee',0,'repas',['Gluten','Lait / Lactose'],'Pain, fromage et crudités de saison, préparés pour la distribution de démonstration.'],
        ['legumes','tanger','Paniers de légumes','fruits-legumes',8,'kg','publiee',0,'legumes',[],'Carottes, courgettes et pommes de terre, proposés par kilogramme.'],
        ['jus','tanger','Jus de fruits frais','boissons',8,'pieces','publiee',0,'fruits',[],'Huit bouteilles de 25 cl de jus d’orange pressé, conservées au froid.'],
    ];
    $reservations = [
        ['yassine-couscous','yassine','couscous','confirmee',2],
        ['yassine-tajine','yassine','tajine','en_attente',1],
        ['yassine-pastilla','yassine','pastilla','retiree',2],
        ['yassine-harira','yassine','harira','annulee',1],
        ['salma-salades','salma','salades','confirmee',2],
        ['salma-pain','salma','pain-traditionnel','retiree',4],
        ['salma-crepes','salma','crepes','retiree',6],
        ['salma-patisseries','salma','patisseries','expiree',2],
        ['amine-croissants','amine','croissants','confirmee',6],
        ['amine-pains','amine','pains-complets','retiree',3],
        ['amine-pizzas','amine','mini-pizzas','annulee',2],
    ];
    $favorites = [
        'yassine'=>['couscous','tajine','sandwich-poulet','fruits'],
        'salma'=>['salades','sandwich-poulet','fruits'],
        'amine'=>['baguettes','muffins','legumes'],
    ];
    $reviews = [
        ['yassine-pastilla',5,'[DÉMO] Pastilla savoureuse, accueil agréable et retrait rapide.'],
        ['salma-pain',4,'[DÉMO] Pain bien emballé et accueil chaleureux. Très bonne expérience.'],
        ['amine-pains',5,'[DÉMO] Pains complets de qualité et retrait ponctuel. Merci pour le partage.'],
    ];
    return compact('accounts','listings','reservations','favorites','reviews');
}
