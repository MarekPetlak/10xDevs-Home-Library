<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\NewBook;
use App\Enum\Category;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<NewBook>
 */
final class BookType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'book.form.title',
            ])
            ->add('authors', TextType::class, [
                'label' => 'book.form.authors',
                'help' => 'book.form.authors_help',
            ])
            ->add('isbn', TextType::class, [
                'label' => 'book.form.isbn',
                // row_attr replaces the theme's default mb-3, so it is repeated here.
                'row_attr' => ['class' => 'mb-3 col-md-6'],
            ])
            ->add('publicationYear', IntegerType::class, [
                'label' => 'book.form.publication_year',
                'required' => true,
                'row_attr' => ['class' => 'mb-3 col-md-6'],
            ])
            ->add('category', EnumType::class, [
                'class' => Category::class,
                'label' => 'book.form.category',
                'placeholder' => 'book.form.category_placeholder',
                'choice_label' => static fn (Category $category): string => $category->getTranslationKey(),
            ])
            ->add('tags', TextType::class, [
                'label' => 'book.form.tags',
                'help' => 'book.form.tags_help',
                'required' => false,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'book.form.description',
                'required' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'book.form.submit',
            ])
            // Rendered only next to the duplicate warning; being clicked records the user's decision.
            ->add('confirm_duplicate', SubmitType::class, [
                'label' => $options['confirm_label'],
                'attr' => ['class' => 'btn-outline-secondary'],
            ]);

        // Strip spaces and hyphens and upper-case, so validators see the stored form.
        $builder->get('isbn')->addModelTransformer(new CallbackTransformer(
            static fn (?string $isbn): ?string => $isbn,
            static fn (?string $isbn): ?string => null === $isbn
                ? null
                : mb_strtoupper(str_replace([' ', '-'], '', $isbn)),
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => NewBook::class,
            // Translation key of the "save despite the warning" button; the edit form words it differently.
            'confirm_label' => 'book.form.confirm_duplicate',
        ]);
        $resolver->setAllowedTypes('confirm_label', 'string');
    }
}
