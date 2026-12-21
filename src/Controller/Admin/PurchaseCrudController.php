<?php

namespace App\Controller\Admin;

use App\Entity\Purchase;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Back-office management of the purchases.
 *
 * Purchases are created by the checkout process only. The administrator
 * can consult them, change their status (e.g. cancel / refund) or delete them.
 *
 * @extends AbstractAuditedCrudController<Purchase>
 */
class PurchaseCrudController extends AbstractAuditedCrudController
{
    public static function getEntityFqcn(): string
    {
        return Purchase::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular('Achat')
            ->setEntityLabelInPlural('Achats')
            ->setDefaultSort(['id' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->disable(Action::NEW);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield AssociationField::new('user', 'Client')->hideOnForm();
        yield TextField::new('itemLabel', 'Formation')->hideOnForm();
        yield AssociationField::new('cursus', 'Cursus')->hideOnForm()->hideOnIndex();
        yield AssociationField::new('lesson', 'Leçon')->hideOnForm()->hideOnIndex();
        yield MoneyField::new('amount', 'Montant')->setCurrency('EUR')->setStoredAsCents(true)->hideOnForm();
        yield ChoiceField::new('status', 'Statut')
            ->setChoices([
                'En attente' => Purchase::STATUS_PENDING,
                'Payé' => Purchase::STATUS_PAID,
                'Annulé' => Purchase::STATUS_CANCELLED,
            ])
            ->renderAsBadges([
                Purchase::STATUS_PENDING => 'warning',
                Purchase::STATUS_PAID => 'success',
                Purchase::STATUS_CANCELLED => 'danger',
            ]);
        yield DateTimeField::new('paidAt', 'Payé le')->hideOnForm();
        yield TextField::new('stripeSessionId', 'Session Stripe')->onlyOnDetail();
        yield from $this->auditFields();
    }
}
