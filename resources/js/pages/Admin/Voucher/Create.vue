<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import { toast } from 'vue-sonner'
import { Card, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { type BreadcrumbItem } from '@/types'
import VoucherForm from './VoucherForm.vue'

defineProps<{
  branches: Array<{ id: number; name: string }>
  activeBranch?: { id: number; name: string } | null
  canChooseBranch?: boolean
}>()

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Voucher', href: '/admin/voucher' },
  { title: 'Tambah Voucher', href: '/admin/voucher/create' },
]

const formRef = ref<any>(null)

function submit() {
  const data = formRef.value.form
  router.post('/admin/voucher', data, {
    onSuccess: () => toast.success('Voucher berhasil ditambahkan'),
  })
}
</script>

<template>
  <Head title="Tambah Voucher" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="py-4 px-3 space-y-4">
      <Card class="px-5">
        <CardHeader>
          <CardTitle>Info Voucher</CardTitle>
        </CardHeader>

        <VoucherForm
          ref="formRef"
          :branches="branches"
          :active-branch="activeBranch"
          :can-choose-branch="canChooseBranch"
        />
      </Card>

      <div class="flex justify-end">
        <Button @click="submit">Simpan</Button>
      </div>
    </div>
  </AppLayout>
</template>
