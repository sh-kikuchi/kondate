<script setup lang="ts">
import { TabPanel } from 'revuekitz'
import AvoidedIngredients from '../components/AvoidedIngredients.vue'
import PasswordForm from '../components/PasswordForm.vue'
import StapleList from '../components/StapleList.vue'
</script>

<template>
  <main>
    <h2>設定</h2>
    <TabPanel background-color="var(--main)" :tabs="['避けたい食材', '常備品', 'パスワード']">
      <template #content0><AvoidedIngredients /></template>
      <template #content1><StapleList /></template>
      <template #content2><PasswordForm /></template>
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
