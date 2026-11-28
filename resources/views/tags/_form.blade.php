<x-form.input name="name" label="Назва" :value="$tag->name ?? null" required />
<x-form.input name="slug" label="Slug" :value="$tag->slug ?? null" pattern="[A-Za-z0-9_-]+" help="Латинські літери, цифри, дефіси та підкреслення" required />
<div class="form-check form-switch mb-4"><input type="hidden" name="active" value="0"><input class="form-check-input" type="checkbox" name="active" id="active" value="1" @checked(old('active', $tag->active ?? true))><label class="form-check-label" for="active">Тег активний</label></div>
<button class="btn btn-primary">{{ $submitLabel }}</button><a href="{{ isset($tag) ? route('tags.show', $tag) : route('tags.index') }}" class="btn btn-outline-secondary">Скасувати</a>
