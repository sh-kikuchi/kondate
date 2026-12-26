<script setup lang="ts">
import { TabPanel } from 'revuekitz'
import AvoidedIngredients from '../components/AvoidedIngredients.vue'
</script>

<template>
  <main>
    <h2>設定</h2>
    <TabPanel :tabs="['避けたい食材']">
      <template #content0><AvoidedIngredients /></template>
    </TabPanel>
  </main>
</template>

<style scoped>
main {
  max-width: 600px;
  margin: 0 auto;
  padding: 16px;
}
</style>
