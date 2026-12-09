import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::index
* @see app/Http/Controllers/Admin/VoucherAdminController.php:139
* @route '/admin/voucher'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/voucher',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::index
* @see app/Http/Controllers/Admin/VoucherAdminController.php:139
* @route '/admin/voucher'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::index
* @see app/Http/Controllers/Admin/VoucherAdminController.php:139
* @route '/admin/voucher'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::index
* @see app/Http/Controllers/Admin/VoucherAdminController.php:139
* @route '/admin/voucher'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::index
* @see app/Http/Controllers/Admin/VoucherAdminController.php:139
* @route '/admin/voucher'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::index
* @see app/Http/Controllers/Admin/VoucherAdminController.php:139
* @route '/admin/voucher'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::index
* @see app/Http/Controllers/Admin/VoucherAdminController.php:139
* @route '/admin/voucher'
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
* @see \App\Http\Controllers\Admin\VoucherAdminController::create
* @see app/Http/Controllers/Admin/VoucherAdminController.php:220
* @route '/admin/voucher/create'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/admin/voucher/create',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::create
* @see app/Http/Controllers/Admin/VoucherAdminController.php:220
* @route '/admin/voucher/create'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::create
* @see app/Http/Controllers/Admin/VoucherAdminController.php:220
* @route '/admin/voucher/create'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::create
* @see app/Http/Controllers/Admin/VoucherAdminController.php:220
* @route '/admin/voucher/create'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::create
* @see app/Http/Controllers/Admin/VoucherAdminController.php:220
* @route '/admin/voucher/create'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::create
* @see app/Http/Controllers/Admin/VoucherAdminController.php:220
* @route '/admin/voucher/create'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::create
* @see app/Http/Controllers/Admin/VoucherAdminController.php:220
* @route '/admin/voucher/create'
*/
createForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

create.form = createForm

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::store
* @see app/Http/Controllers/Admin/VoucherAdminController.php:225
* @route '/admin/voucher'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/voucher',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::store
* @see app/Http/Controllers/Admin/VoucherAdminController.php:225
* @route '/admin/voucher'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::store
* @see app/Http/Controllers/Admin/VoucherAdminController.php:225
* @route '/admin/voucher'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::store
* @see app/Http/Controllers/Admin/VoucherAdminController.php:225
* @route '/admin/voucher'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::store
* @see app/Http/Controllers/Admin/VoucherAdminController.php:225
* @route '/admin/voucher'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::usages
* @see app/Http/Controllers/Admin/VoucherAdminController.php:170
* @route '/admin/voucher/{voucher}/usages'
*/
export const usages = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: usages.url(args, options),
    method: 'get',
})

usages.definition = {
    methods: ["get","head"],
    url: '/admin/voucher/{voucher}/usages',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::usages
* @see app/Http/Controllers/Admin/VoucherAdminController.php:170
* @route '/admin/voucher/{voucher}/usages'
*/
usages.url = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { voucher: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { voucher: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            voucher: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        voucher: typeof args.voucher === 'object'
        ? args.voucher.id
        : args.voucher,
    }

    return usages.definition.url
            .replace('{voucher}', parsedArgs.voucher.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::usages
* @see app/Http/Controllers/Admin/VoucherAdminController.php:170
* @route '/admin/voucher/{voucher}/usages'
*/
usages.get = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: usages.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::usages
* @see app/Http/Controllers/Admin/VoucherAdminController.php:170
* @route '/admin/voucher/{voucher}/usages'
*/
usages.head = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: usages.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::usages
* @see app/Http/Controllers/Admin/VoucherAdminController.php:170
* @route '/admin/voucher/{voucher}/usages'
*/
const usagesForm = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: usages.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::usages
* @see app/Http/Controllers/Admin/VoucherAdminController.php:170
* @route '/admin/voucher/{voucher}/usages'
*/
usagesForm.get = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: usages.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::usages
* @see app/Http/Controllers/Admin/VoucherAdminController.php:170
* @route '/admin/voucher/{voucher}/usages'
*/
usagesForm.head = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: usages.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

usages.form = usagesForm

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::edit
* @see app/Http/Controllers/Admin/VoucherAdminController.php:237
* @route '/admin/voucher/{voucher}/edit'
*/
export const edit = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/admin/voucher/{voucher}/edit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::edit
* @see app/Http/Controllers/Admin/VoucherAdminController.php:237
* @route '/admin/voucher/{voucher}/edit'
*/
edit.url = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { voucher: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { voucher: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            voucher: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        voucher: typeof args.voucher === 'object'
        ? args.voucher.id
        : args.voucher,
    }

    return edit.definition.url
            .replace('{voucher}', parsedArgs.voucher.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::edit
* @see app/Http/Controllers/Admin/VoucherAdminController.php:237
* @route '/admin/voucher/{voucher}/edit'
*/
edit.get = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::edit
* @see app/Http/Controllers/Admin/VoucherAdminController.php:237
* @route '/admin/voucher/{voucher}/edit'
*/
edit.head = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::edit
* @see app/Http/Controllers/Admin/VoucherAdminController.php:237
* @route '/admin/voucher/{voucher}/edit'
*/
const editForm = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::edit
* @see app/Http/Controllers/Admin/VoucherAdminController.php:237
* @route '/admin/voucher/{voucher}/edit'
*/
editForm.get = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::edit
* @see app/Http/Controllers/Admin/VoucherAdminController.php:237
* @route '/admin/voucher/{voucher}/edit'
*/
editForm.head = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

edit.form = editForm

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::update
* @see app/Http/Controllers/Admin/VoucherAdminController.php:261
* @route '/admin/voucher/{voucher}'
*/
export const update = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/admin/voucher/{voucher}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::update
* @see app/Http/Controllers/Admin/VoucherAdminController.php:261
* @route '/admin/voucher/{voucher}'
*/
update.url = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { voucher: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { voucher: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            voucher: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        voucher: typeof args.voucher === 'object'
        ? args.voucher.id
        : args.voucher,
    }

    return update.definition.url
            .replace('{voucher}', parsedArgs.voucher.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::update
* @see app/Http/Controllers/Admin/VoucherAdminController.php:261
* @route '/admin/voucher/{voucher}'
*/
update.put = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::update
* @see app/Http/Controllers/Admin/VoucherAdminController.php:261
* @route '/admin/voucher/{voucher}'
*/
const updateForm = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::update
* @see app/Http/Controllers/Admin/VoucherAdminController.php:261
* @route '/admin/voucher/{voucher}'
*/
updateForm.put = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see \App\Http\Controllers\Admin\VoucherAdminController::toggleActive
* @see app/Http/Controllers/Admin/VoucherAdminController.php:291
* @route '/admin/voucher/{voucher}/toggle-active'
*/
export const toggleActive = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: toggleActive.url(args, options),
    method: 'put',
})

toggleActive.definition = {
    methods: ["put"],
    url: '/admin/voucher/{voucher}/toggle-active',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::toggleActive
* @see app/Http/Controllers/Admin/VoucherAdminController.php:291
* @route '/admin/voucher/{voucher}/toggle-active'
*/
toggleActive.url = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { voucher: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { voucher: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            voucher: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        voucher: typeof args.voucher === 'object'
        ? args.voucher.id
        : args.voucher,
    }

    return toggleActive.definition.url
            .replace('{voucher}', parsedArgs.voucher.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::toggleActive
* @see app/Http/Controllers/Admin/VoucherAdminController.php:291
* @route '/admin/voucher/{voucher}/toggle-active'
*/
toggleActive.put = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: toggleActive.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::toggleActive
* @see app/Http/Controllers/Admin/VoucherAdminController.php:291
* @route '/admin/voucher/{voucher}/toggle-active'
*/
const toggleActiveForm = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleActive.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::toggleActive
* @see app/Http/Controllers/Admin/VoucherAdminController.php:291
* @route '/admin/voucher/{voucher}/toggle-active'
*/
toggleActiveForm.put = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleActive.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

toggleActive.form = toggleActiveForm

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::destroy
* @see app/Http/Controllers/Admin/VoucherAdminController.php:275
* @route '/admin/voucher/{voucher}'
*/
export const destroy = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/voucher/{voucher}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::destroy
* @see app/Http/Controllers/Admin/VoucherAdminController.php:275
* @route '/admin/voucher/{voucher}'
*/
destroy.url = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { voucher: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { voucher: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            voucher: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        voucher: typeof args.voucher === 'object'
        ? args.voucher.id
        : args.voucher,
    }

    return destroy.definition.url
            .replace('{voucher}', parsedArgs.voucher.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::destroy
* @see app/Http/Controllers/Admin/VoucherAdminController.php:275
* @route '/admin/voucher/{voucher}'
*/
destroy.delete = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::destroy
* @see app/Http/Controllers/Admin/VoucherAdminController.php:275
* @route '/admin/voucher/{voucher}'
*/
const destroyForm = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\VoucherAdminController::destroy
* @see app/Http/Controllers/Admin/VoucherAdminController.php:275
* @route '/admin/voucher/{voucher}'
*/
destroyForm.delete = (args: { voucher: number | { id: number } } | [voucher: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const voucher = {
    index: Object.assign(index, index),
    create: Object.assign(create, create),
    store: Object.assign(store, store),
    usages: Object.assign(usages, usages),
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
    toggleActive: Object.assign(toggleActive, toggleActive),
    destroy: Object.assign(destroy, destroy),
}

export default voucher