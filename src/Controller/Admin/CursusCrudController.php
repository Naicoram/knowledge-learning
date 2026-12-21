<?php

namespace App\Controller\Admin;

use App\Entity\Cursus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Back-office management of the cursus.
 *
 * @extends AbstractAuditedCrudController<Cursus>
 */
class CursusCrudController extends AbstractAuditedCrudController
{
    public static function getEntityFqcn(): string
    {
        return Cursus::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular('Cursus')
            ->setEntityLabelInPlural('Cursus');
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield TextField::new('title', 'Titre');
        yield AssociationField::new('theme', 'Thème');
        // Prices are stored in cents in the database.
        yield MoneyField::new('price', 'Prix')->setCurrency('EUR')->setStoredAsCents(true);
        yield TextareaField::new('description', 'Description')->hideOnIndex();
        yield AssociationField::new('lessons', 'Leçons')->onlyOnIndex();
        yield from $this->auditFields();
    }
}
