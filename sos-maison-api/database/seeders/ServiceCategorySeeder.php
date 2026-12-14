<?php

namespace Database\Seeders;

use App\Modules\Common\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    public function run()
    {
        // Slugs reused from the original 5-category placeholder list
        // (plomberie/electricite/jardinage/menage/menuiserie) keep their
        // existing ids so dev/test data referencing them (artisan_categories,
        // missions.service_category_id) doesn't dangle — only the display
        // name changed, to match the real job-title taxonomy below.
        $categories = [
            ['slug' => 'chauffeur', 'name' => 'Chauffeur', 'icon' => 'car'],
            ['slug' => 'electricite', 'name' => 'Électricien', 'icon' => 'flash'],
            ['slug' => 'plomberie', 'name' => 'Plombier', 'icon' => 'water'],
            ['slug' => 'peintre-batiment', 'name' => 'Peintre en bâtiment', 'icon' => 'color-palette'],
            ['slug' => 'livreur-coursier', 'name' => 'Livreur & coursier', 'icon' => 'bicycle'],
            ['slug' => 'frigoriste-climatisation', 'name' => 'Frigoriste & climatisation', 'icon' => 'snow'],
            ['slug' => 'macon', 'name' => 'Maçon', 'icon' => 'construct'],
            ['slug' => 'ouvrier-journalier', 'name' => 'Ouvrier & journalier', 'icon' => 'hammer'],
            ['slug' => 'gardien-securite', 'name' => 'Gardien & sécurité', 'icon' => 'shield'],
            ['slug' => 'decorateur', 'name' => 'Décorateur', 'icon' => 'color-palette'],
            ['slug' => 'menuiserie', 'name' => 'Menuisier', 'icon' => 'hammer'],
            ['slug' => 'entrepreneur-batiment', 'name' => 'Entrepreneur en bâtiment', 'icon' => 'business'],
            ['slug' => 'serveur', 'name' => 'Serveur', 'icon' => 'restaurant'],
            ['slug' => 'cuisinier', 'name' => 'Cuisinier', 'icon' => 'restaurant'],
            ['slug' => 'reparateur-electromenager', 'name' => "Réparateur d'électroménager", 'icon' => 'build'],
            ['slug' => 'transport-demenagement', 'name' => 'Transport & déménagement', 'icon' => 'car'],
            ['slug' => 'professeur-formateur', 'name' => 'Professeur & formateur', 'icon' => 'school'],
            ['slug' => 'forgeron-ferronnier', 'name' => 'Forgeron & ferronnier', 'icon' => 'flame'],
            ['slug' => 'menuisier-aluminium', 'name' => 'Menuisier aluminium', 'icon' => 'hammer'],
            ['slug' => 'infirmier-aide-soignant', 'name' => 'Infirmier & aide-soignant', 'icon' => 'medkit'],
            ['slug' => 'soudeur', 'name' => 'Soudeur', 'icon' => 'flame'],
            ['slug' => 'mecanicien', 'name' => 'Mécanicien', 'icon' => 'construct'],
            ['slug' => 'menage', 'name' => 'Ménage & nettoyage', 'icon' => 'sparkles'],
            ['slug' => 'technicien-informatique', 'name' => 'Technicien informatique', 'icon' => 'desktop'],
            ['slug' => 'jardinage', 'name' => 'Jardinier', 'icon' => 'leaf'],
            ['slug' => 'patissier', 'name' => 'Pâtissier', 'icon' => 'restaurant'],
            ['slug' => 'couturier', 'name' => 'Couturier', 'icon' => 'shirt'],
            ['slug' => 'depannage-remorquage', 'name' => 'Dépannage & remorquage', 'icon' => 'car'],
            ['slug' => 'coiffeur', 'name' => 'Coiffeur', 'icon' => 'cut'],
            ['slug' => 'installateur-iptv-parabole', 'name' => 'Installateur IPTV & parabole', 'icon' => 'wifi'],
            ['slug' => 'garde-enfants', 'name' => "Garde d'enfants", 'icon' => 'people'],
            ['slug' => 'marbrier', 'name' => 'Marbrier', 'icon' => 'cube'],
            ['slug' => 'lavage-auto', 'name' => 'Lavage auto', 'icon' => 'car'],
            ['slug' => 'polissage-carrelage', 'name' => 'Polissage de carrelage', 'icon' => 'construct'],
            ['slug' => 'electricien-auto', 'name' => 'Électricien auto', 'icon' => 'flash'],
            ['slug' => 'photographe', 'name' => 'Photographe', 'icon' => 'camera'],
        ];

        foreach ($categories as $category) {
            ServiceCategory::query()->updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
