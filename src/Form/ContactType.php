<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Contact;
use App\Entity\Tag;
use App\Repository\CategoryRepository;
use App\Repository\TagRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Имя',
                'attr' => ['placeholder' => 'Иван', 'maxlength' => 100],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Фамилия',
                'attr' => ['placeholder' => 'Иванов', 'maxlength' => 100],
            ])
            ->add('phone', TextType::class, [
                'label' => 'Телефон',
                'attr' => ['placeholder' => '+7 999 123-45-67', 'maxlength' => 30],
            ])
            ->add('email', EmailType::class, [
                'label' => 'E-mail',
                'required' => false,
                'attr' => ['placeholder' => 'ivanov@example.com', 'maxlength' => 180],
            ])
            ->add('company', TextType::class, [
                'label' => 'Компания',
                'required' => false,
                'attr' => ['placeholder' => 'ООО «Ромашка»', 'maxlength' => 150],
            ])
            ->add('avatarFile', FileType::class, [
                'label' => 'Аватар (JPG, PNG, WEBP или GIF, до 2 МБ)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        maxSizeMessage: 'Файл слишком большой ({{ size }} {{ suffix }}). Максимально допустимый размер — {{ limit }} {{ suffix }}.',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                        mimeTypesMessage: 'Загрузите изображение в формате JPG, PNG, WEBP или GIF.',
                    ),
                ],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'label' => 'Категория',
                'choice_label' => 'name',
                'placeholder' => '— Выберите категорию —',
                'query_builder' => static fn (CategoryRepository $repository) => $repository
                    ->createQueryBuilder('c')
                    ->orderBy('c.name', 'ASC'),
            ])
            ->add('tags', EntityType::class, [
                'class' => Tag::class,
                'label' => 'Теги',
                'choice_label' => 'name',
                'multiple' => true,
                'expanded' => false,
                'required' => false,
                'by_reference' => false,
                'attr' => ['size' => 5],
                'query_builder' => static fn (TagRepository $repository) => $repository
                    ->createQueryBuilder('t')
                    ->orderBy('t.name', 'ASC'),
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Сохранить',
                'attr' => ['class' => 'btn btn-primary'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Contact::class,
        ]);
    }
}
