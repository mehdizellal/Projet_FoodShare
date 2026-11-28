<?php
declare(strict_types=1);
function fsPageStart(string $title,string $active=''): void {
 $pageTitle=$title;$activePage=$active;require FOODSHARE_ROOT.'/includes/header.php';
 echo '<main id="main-content" class="workspace"><span class="eyebrow">FoodShare · '.fs_text('Votre espace solidaire').'</span><h1>'.fs_text($title).'</h1>';
}
function fsPageEnd(): void {echo '</main>';require FOODSHARE_ROOT.'/includes/footer.php';}
function fsErrors(array $errors): void {
 if(!$errors)return;echo '<div class="notice notice-error" role="alert"><ul>';
 foreach($errors as $error)echo '<li>'.fs_e($error).'</li>';echo '</ul></div>';
}
function fsField(string $label,string $name,mixed $value='',string $type='text',bool $required=true,string $extra=''): void {
 echo '<div class="form-field"><label for="'.fs_e($name).'">'.fs_text($label).'</label>';
 if($type==='textarea')echo '<textarea id="'.fs_e($name).'" name="'.fs_e($name).'" rows="4" '.($required?'required ':'').$extra.'>'.fs_e($value).'</textarea>';
 else echo '<input id="'.fs_e($name).'" name="'.fs_e($name).'" type="'.fs_e($type).'"'.($type==='file'?'':' value="'.fs_e($value).'"').' '.($required?'required ':'').$extra.'>';
 echo '</div>';
}
function fsSelect(string $label,string $name,mixed $value,array $options): void {
 echo '<div class="form-field"><label for="'.fs_e($name).'">'.fs_text($label).'</label><select id="'.fs_e($name).'" name="'.fs_e($name).'">';
 foreach($options as $key=>$text)echo '<option value="'.fs_e($key).'"'.((string)$value===(string)$key?' selected':'').'>'.fs_text($text).'</option>';echo '</select></div>';
}
function fsCsrfField(): void {echo '<input type="hidden" name="csrf_token" value="'.fs_e(fs_csrf_token()).'">';}
function fsPagination(int $page,int $pages,string $route,array $query=[]): void {
 if($pages<=1)return;echo '<nav class="space-pagination" aria-label="Pagination">';
 foreach(['Précédent'=>$page-1,'Suivant'=>$page+1] as $label=>$p)if($p>=1&&$p<=$pages)echo '<a class="button button-outline" href="'.fs_e(fs_url($route.'?'.http_build_query($query+['page'=>$p]))).'">'.fs_text($label).'</a>';
 echo '<span>'.(int)$page.' / '.(int)$pages.'</span></nav>';
}
function fsDonorProfile(array $user): array {
 $p=fsOne('SELECT * FROM fs_donor_profiles WHERE user_id=?',[$user['id']]);if(!$p)fs_redirect('profil-donneur.php');return $p;
}
function fsLeafletAssets(): void {
 echo '<link rel="stylesheet" href="'.fs_e(fs_url('assets/vendor/leaflet/leaflet.css')).'"><script defer src="'.fs_e(fs_url('assets/vendor/leaflet/leaflet.js')).'"></script>';
}
function fsOfferSection(string $title,array $offers): void {
 echo '<section><h2>'.fs_text($title).'</h2><div class="offers-grid">';
 if(!$offers)echo '<p class="muted">'.fs_text('Aucune offre disponible pour le moment.').'</p>';
 foreach($offers as $offer)require FOODSHARE_ROOT.'/includes/offre-card.php';
 echo '</div></section>';
}
