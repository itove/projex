<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\SettlementReview;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class SettlementReviewCrudController extends AbstractLifecycleStageCrudController
{
    public static function getEntityFqcn(): string
    {
        return SettlementReview::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular('结算复审流程')
            ->setEntityLabelInPlural('结算复审流程管理')
            ->setPageTitle(Crud::PAGE_INDEX, '结算复审流程列表')
            ->setPageTitle(Crud::PAGE_NEW, '新建结算复审流程')
            ->setPageTitle(Crud::PAGE_EDIT, '编辑结算复审流程')
            ->setPageTitle(Crud::PAGE_DETAIL, '结算复审流程详情')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(20);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('project', '所属项目')
            ->setRequired(true)
            ->autocomplete()
            ->setColumns(12);

        yield DateField::new('reviewDate', '复审日期')
            ->setRequired(false)
            ->setColumns(6)
            ->setHelp('项目结算复审完成的日期');

        yield TextField::new('reviewUnit', '复审机构')
            ->setRequired(false)
            ->setColumns(6)
            ->setHelp('承担结算复审的部门或第三方机构名称');

        foreach ($this->configureFilesFields('结算复审相关的文件：结算复审申请表、复审报告、定案表等') as $field) {
            yield $field;
        }

        yield CollectionField::new('images', '附件图片')
            ->onlyOnDetail()
            ->setHelp('结算复审相关的图片资料');

        yield TextareaField::new('reviewConclusionDetails', '复审结论')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('结算复审的总体结论与最终审定意见');

        yield TextareaField::new('reviewAdjustmentDetails', '复审核增核减明细')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('复审相较初审的核增核减金额及原因说明');

        yield TextareaField::new('disputeHandlingDetails', '复审争议处理说明')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('复审过程中争议事项的核对、协商与处理结果');

        yield TextareaField::new('finalConfirmationDetails', '最终定案确认说明')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('各方对最终复审定案金额及闭环事项的确认情况');

        yield DateTimeField::new('createdAt', '创建时间')
            ->hideOnForm()
            ->setColumns(6);

        yield DateTimeField::new('updatedAt', '更新时间')
            ->hideOnForm()
            ->hideOnIndex()
            ->setColumns(6);
    }

    public function configureActions(Actions $actions): Actions
    {
        $reviewAction = Action::new('review', '审核')
            ->linkToCrudAction('reviewStage')
            ->setCssClass('btn btn-primary')
            ->renderAsButton();

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $reviewAction)
            ->setPermission(Action::DELETE, 'ROLE_ADMIN');
    }

    #[AdminRoute(path: '/{entityId}/review-stage', name: 'review_stage')]
    public function reviewStage(AdminContext $context): Response
    {
        $entity = $context->getEntity()->getInstance();

        $this->addFlash('info', '审核功能开发中');

        $adminUrlGenerator = $this->container->get(AdminUrlGenerator::class);
        $url = $adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($entity->getId())
            ->generateUrl();

        return $this->redirect($url);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('project', '项目'))
            ->add(DateTimeFilter::new('reviewDate', '复审日期'))
            ->add(DateTimeFilter::new('createdAt', '创建时间'));
    }
}
