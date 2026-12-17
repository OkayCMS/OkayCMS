# Действия возле SEO-полей и в TinyMCE

В init модуля зарегистрируйте нужные блоки.

```php
$this->addBackendBlock('admin_field_actions', 'field_actions.tpl');
$this->addBackendBlock('admin_editor_actions', 'editor_actions.tpl');
```

Первый блок вызывается для каждой пары product, category, brand и meta_title, meta_description, meta_keywords. В vars передаются entity, field, entityId (null для новой записи), contentLanguageId и formId. Проверяйте права в модуле и на сервере. Не отправляйте форму целиком. Пример вывода в field_actions.tpl

```smarty
{if $entity == 'product' && $field == 'meta_title'}
    <button type="button" data-field="{$field|escape}" class="fn_example_count">{$btr->example_count|escape}</button>
{/if}
```

В обработчике кнопки получите поле через this.form.elements.namedItem(this.dataset.field). OkayEditorActions.field(element) предоставляет getContent() и setContent(text) для обычных полей. Подключайте обработчик один раз.

Второй блок загружается перед инициализацией TinyMCE. Регистрируйте действия синхронно из editor_actions.tpl. Пример

```smarty
<script>
OkayEditorActions.register({
    id: 'example_words',
    label: '{$btr->example_count|escape:"javascript"}',
    order: 40,
    supports: ctx => ctx.field === 'description',
    run: ctx => window.alert((ctx.getContent().replace(/<[^>]*>/g, ' ').match(/\S+/g) || []).length)
});
</script>
```

Уникальный id начинается с латинской строчной буквы, далее допустимы строчные буквы, цифры и подчёркивания. Сортировка по order (по умолчанию 100), затем id. Повторная регистрация игнорируется. supports выполняется до создания редактора, editor равен null. Проверяйте только entity, field, form, entityId и contentLanguageId. В run доступны editor, getContent и setContent. Передавайте только проверенный HTML. Действия привязаны к экземпляру редактора. Если модуль добавляет собственные внешние слушатели, удаляйте их при событии remove.

Проверка с Node.js 18+ — `node tests/js/editor_actions.test.js`. На стенде проверьте три формы без модулей и с двумя модулями, обе длины описания, создание и редактирование, смену языка, повторную инициализацию, отмену, табуляцию, мобильную ширину и прежнюю генерацию.
