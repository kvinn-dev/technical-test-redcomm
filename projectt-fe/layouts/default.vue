<template>
  <div class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
        <div class="flex items-center gap-3">
          <span class="rounded bg-slate-900 px-2 py-1 text-xs font-semibold text-white">
            INVENTORY
          </span>
          <h1 class="text-base font-semibold text-slate-800">
            Multi-Warehouse Inventory
          </h1>
        </div>
        <nav class="flex items-center gap-4 text-sm text-slate-600">
          <NuxtLink to="/" class="hover:text-slate-900">Home</NuxtLink>
        </nav>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
      <slot />
    </main>
  </div>
</template>
