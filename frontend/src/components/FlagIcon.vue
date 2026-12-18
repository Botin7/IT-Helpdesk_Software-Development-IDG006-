<template>
  <!-- Cambodia Flag (Khmer) -->
  <svg
    v-if="code === 'km'"
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 30 20"
    width="22"
    height="15"
    class="flag-svg mr-2"
    aria-label="Cambodia Flag"
  >
    <rect width="30" height="20" fill="#032EA1" />
    <rect y="5" width="30" height="10" fill="#E00025" />
    <!-- Angkor Wat Silhouette -->
    <rect x="9" y="13.2" width="12" height="1.1" fill="#FFFFFF" />
    <rect x="10.2" y="11.2" width="9.6" height="2" fill="#FFFFFF" />
    <path d="M11 11.2 L11.9 8.3 L12.8 11.2 Z" fill="#FFFFFF" />
    <path d="M13.9 11.2 L15 6.8 L16.1 11.2 Z" fill="#FFFFFF" />
    <path d="M17.2 11.2 L18.1 8.3 L19 11.2 Z" fill="#FFFFFF" />
  </svg>

  <!-- US Flag (English) -->
  <svg
    v-else
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 30 20"
    width="22"
    height="15"
    class="flag-svg mr-2"
    aria-label="English Flag"
  >
    <rect width="30" height="20" fill="#FFFFFF" />
    <g fill="#B22234">
      <rect y="0" width="30" height="1.54" />
      <rect y="3.08" width="30" height="1.54" />
      <rect y="6.15" width="30" height="1.54" />
      <rect y="9.23" width="30" height="1.54" />
      <rect y="12.31" width="30" height="1.54" />
      <rect y="15.38" width="30" height="1.54" />
      <rect y="18.46" width="30" height="1.54" />
    </g>
    <rect width="12.5" height="10.77" fill="#3C3B6E" />
    <g fill="#FFFFFF">
      <circle cx="2.5" cy="2.2" r="0.65" />
      <circle cx="6.2" cy="2.2" r="0.65" />
      <circle cx="10" cy="2.2" r="0.65" />
      <circle cx="4.3" cy="5.3" r="0.65" />
      <circle cx="8.1" cy="5.3" r="0.65" />
      <circle cx="2.5" cy="8.4" r="0.65" />
      <circle cx="6.2" cy="8.4" r="0.65" />
      <circle cx="10" cy="8.4" r="0.65" />
    </g>
  </svg>
</template>

<script setup>
defineProps({
  code: {
    type: String,
    default: 'en',
  },
})
</script>

<style scoped>
.flag-svg {
  border-radius: 2px;
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.15);
  flex-shrink: 0;
  vertical-align: middle;
}
</style>