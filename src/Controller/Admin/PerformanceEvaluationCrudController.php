<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\PerformanceEvaluation;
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

class PerformanceEvaluationCrudController extends AbstractLifecycleStageCrudController
{
    public static function getEntityFqcn(): string
    {
        return PerformanceEvaluation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular('绩效评价流程')
            ->setEntityLabelInPlural('绩效评价流程管理')
            ->setPageTitle(Crud::PAGE_INDEX, '绩效评价流程列表')
            ->setPageTitle(Crud::PAGE_NEW, '新建绩效评价流程')
            ->setPageTitle(Crud::PAGE_EDIT, '编辑绩效评价流程')
            ->setPageTitle(Crud::PAGE_DETAIL, '绩效评价流程详情')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(20);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('project', '所属项目')
            ->setRequired(true)
            ->autocomplete()
            ->setColumns(12);

        yield DateField::new('evaluationDate', '评价日期')
            ->setRequired(false)
            ->setColumns(6)
            ->setHelp('项目绩效评价完成的日期');

        yield TextField::new('evaluationUnit', '评价机构')
            ->setRequired(false)
            ->setColumns(6)
            ->setHelp('承担绩效评价的部门或第三方机构名称');

        foreach ($this->configureFilesFields('绩效评价相关的文件：绩效自评报告、绩效评价报告、指标表等') as $field) {
            yield $field;
        }

        yield CollectionField::new('images', '附件图片')
            ->onlyOnDetail()
            ->setHelp('绩效评价相关的图片资料');

        yield TextareaField::new('evaluationResultDetails', '绩效评价结论')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('项目绩效评价的总体结论与等级评定');

        yield TextareaField::new('indicatorAchievementDetails', '指标完成情况')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('各项产出指标、效益指标和满意度指标的完成情况');

        yield TextareaField::new('benefitAnalysisDetails', '经济与社会效益分析')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('项目建成后的经济效益、社会效益及可持续性分析');

        yield TextareaField::new('issuesAndSuggestionsDetails', '存在问题及改进建议')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('评价发现的主要问题及后续整改或改进建议');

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
            ->add(DateTimeFilter::new('evaluationDate', '评价日期'))
            ->add(DateTimeFilter::new('createdAt', '创建时间'));
    }
}
