import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::index
* @see app/Http/Controllers/Admin/OngkosKirimController.php:32
* @route '/settings/ongkos-kirim'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/settings/ongkos-kirim',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::index
* @see app/Http/Controllers/Admin/OngkosKirimController.php:32
* @route '/settings/ongkos-kirim'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::index
* @see app/Http/Controllers/Admin/OngkosKirimController.php:32
* @route '/settings/ongkos-kirim'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::index
* @see app/Http/Controllers/Admin/OngkosKirimController.php:32
* @route '/settings/ongkos-kirim'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::index
* @see app/Http/Controllers/Admin/OngkosKirimController.php:32
* @route '/settings/ongkos-kirim'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::index
* @see app/Http/Controllers/Admin/OngkosKirimController.php:32
* @route '/settings/ongkos-kirim'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::index
* @see app/Http/Controllers/Admin/OngkosKirimController.php:32
* @route '/settings/ongkos-kirim'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::store
* @see app/Http/Controllers/Admin/OngkosKirimController.php:58
* @route '/settings/ongkos-kirim'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/settings/ongkos-kirim',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::store
* @see app/Http/Controllers/Admin/OngkosKirimController.php:58
* @route '/settings/ongkos-kirim'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::store
* @see app/Http/Controllers/Admin/OngkosKirimController.php:58
* @route '/settings/ongkos-kirim'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::store
* @see app/Http/Controllers/Admin/OngkosKirimController.php:58
* @route '/settings/ongkos-kirim'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::store
* @see app/Http/Controllers/Admin/OngkosKirimController.php:58
* @route '/settings/ongkos-kirim'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::update
* @see app/Http/Controllers/Admin/OngkosKirimController.php:68
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
export const update = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/settings/ongkos-kirim/{ongkosKirim}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::update
* @see app/Http/Controllers/Admin/OngkosKirimController.php:68
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
update.url = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ongkosKirim: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { ongkosKirim: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            ongkosKirim: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        ongkosKirim: typeof args.ongkosKirim === 'object'
        ? args.ongkosKirim.id
        : args.ongkosKirim,
    }

    return update.definition.url
            .replace('{ongkosKirim}', parsedArgs.ongkosKirim.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::update
* @see app/Http/Controllers/Admin/OngkosKirimController.php:68
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
update.put = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::update
* @see app/Http/Controllers/Admin/OngkosKirimController.php:68
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
const updateForm = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::update
* @see app/Http/Controllers/Admin/OngkosKirimController.php:68
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
updateForm.put = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::destroy
* @see app/Http/Controllers/Admin/OngkosKirimController.php:78
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
export const destroy = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/settings/ongkos-kirim/{ongkosKirim}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::destroy
* @see app/Http/Controllers/Admin/OngkosKirimController.php:78
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
destroy.url = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ongkosKirim: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { ongkosKirim: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            ongkosKirim: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        ongkosKirim: typeof args.ongkosKirim === 'object'
        ? args.ongkosKirim.id
        : args.ongkosKirim,
    }

    return destroy.definition.url
            .replace('{ongkosKirim}', parsedArgs.ongkosKirim.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::destroy
* @see app/Http/Controllers/Admin/OngkosKirimController.php:78
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
destroy.delete = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::destroy
* @see app/Http/Controllers/Admin/OngkosKirimController.php:78
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
const destroyForm = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OngkosKirimController::destroy
* @see app/Http/Controllers/Admin/OngkosKirimController.php:78
* @route '/settings/ongkos-kirim/{ongkosKirim}'
*/
destroyForm.delete = (args: { ongkosKirim: number | { id: number } } | [ongkosKirim: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const ongkosKirim = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
}

export default ongkosKirim