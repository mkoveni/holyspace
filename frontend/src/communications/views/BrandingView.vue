<template>
  <div class="directory-workspace">
    <DirectoryHeading
      eyebrow="A FIRST IMPRESSION IN EVERY INBOX"
      subtitle="Choose the name, logo and colours that frame every email your church sends."
      title="Your email header."
    >
      <v-btn
        prepend-icon="mdi-arrow-left"
        to="/communications/templates"
        variant="text"
      >
        Email templates
      </v-btn>
    </DirectoryHeading>

    <v-alert
      v-if="error"
      class="mb-5"
      type="error"
      variant="tonal"
    >
      {{ error }}
    </v-alert>

    <v-alert
      v-if="notice"
      class="mb-5"
      closable
      type="success"
      variant="tonal"
      @click:close="notice = ''"
    >
      {{ notice }}
    </v-alert>

    <div
      v-if="loaded"
      class="branding-layout"
    >
      <section class="directory-surface branding-form">
        <v-text-field
          v-model="branding.appName"
          :disabled="readOnly || busy"
          label="Application name"
          maxlength="80"
        />

        <v-text-field
          v-model="logoUrl"
          :disabled="readOnly || busy"
          hint="A full https:// address of a PNG or JPG, about 200 px tall. Leave empty to show a monogram."
          label="Logo address"
          maxlength="500"
          persistent-hint
        />

        <v-text-field
          v-model="tagline"
          class="mt-4"
          :disabled="readOnly || busy"
          label="Tagline"
          maxlength="120"
        />

        <div class="branding-colour">
          <label for="accent">Accent colour</label>

          <input
            id="accent"
            v-model="branding.accentColor"
            :disabled="readOnly || busy"
            type="color"
          >

          <code>{{ branding.accentColor.toUpperCase() }}</code>
        </div>

        <label class="branding-label">Header style</label>

        <v-btn-toggle
          v-model="branding.headerStyle"
          color="primary"
          density="comfortable"
          :disabled="readOnly || busy"
          mandatory
          variant="outlined"
        >
          <v-btn value="BRAND">Brand colour</v-btn>

          <v-btn value="LIGHT">Light with accent line</v-btn>
        </v-btn-toggle>

        <v-textarea
          v-model="footerText"
          auto-grow
          class="mt-6"
          :disabled="readOnly || busy"
          hint="Shown above “Sent with care” at the bottom of every email, such as your address."
          label="Footer text"
          maxlength="500"
          persistent-hint
          rows="2"
        />

        <div class="branding-actions">
          <v-btn
            v-if="!readOnly"
            color="primary"
            :loading="busy"
            @click="save"
          >
            Save email header
          </v-btn>

          <p
            v-else
            class="directory-muted"
          >
            You can view the header but not change it.
          </p>
        </div>
      </section>

      <aside aria-label="Email preview">
        <p class="branding-label">Preview</p>

        <EmailPreview
          framed
          :html="previewHtml"
          title="Email header preview"
        />
      </aside>
    </div>

    <v-progress-linear
      v-else-if="!error"
      indeterminate
    />
  </div>
</template>
<script setup lang="ts">
  import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
  import { extractErrorMessage } from '@/composables/apiErrors'
  import DirectoryHeading from '@/directory/components/DirectoryHeading.vue'
  import { useAuthStore } from '@/stores/auth'
  import { brandingApi, type EmailBranding } from '../api'
  import EmailPreview from '../components/EmailPreview.vue'
  import '@/directory/directory.scss'
  const auth = useAuthStore()
  const readOnly = computed(
    () => !auth.hasPermission('communications.templates.manage'),
  )
  const branding = reactive<EmailBranding>({
    appName: '',
    logoUrl: null,
    tagline: null,
    accentColor: '#1B6B55',
    headerStyle: 'BRAND',
    footerText: null,
    version: 0,
  })
  const loaded = ref(false),
        previewHtml = ref(''),
        busy = ref(false),
        error = ref(''),
        notice = ref('')
  // Optional fields are edited as text and stored as null when empty.
  const logoUrl = optionalField('logoUrl'),
        tagline = optionalField('tagline'),
        footerText = optionalField('footerText')
  function optionalField (key: 'logoUrl' | 'tagline' | 'footerText') {
    return computed({
      get: () => branding[key] ?? '',
      set: (value: string) => {
        branding[key] = value.trim() === '' ? null : value
      },
    })
  }
  let timer: ReturnType<typeof setTimeout> | undefined
  async function refreshPreview () {
    if (!loaded.value) {
      return
    }
    try {
      previewHtml.value = (await brandingApi.preview(branding)).html
      error.value = ''
    } catch (error_) {
      error.value = extractErrorMessage(error_)
    }
  }
  watch(
    branding,
    () => {
      if (!loaded.value) {
        return
      }
      clearTimeout(timer)
      timer = setTimeout(refreshPreview, 400)
    },
    { deep: true },
  )
  onBeforeUnmount(() => clearTimeout(timer))
  async function save () {
    busy.value = true
    error.value = ''
    try {
      branding.version = (await brandingApi.save(branding)).version
      notice.value = 'Saved. Every email sent from now on uses this header.'
    } catch (error_) {
      error.value = extractErrorMessage(error_)
    } finally {
      busy.value = false
    }
  }
  onMounted(async () => {
    try {
      Object.assign(branding, await brandingApi.get())
      loaded.value = true
      await refreshPreview()
    } catch (error_) {
      error.value = extractErrorMessage(error_)
    }
  })
</script>
<style scoped>
  .branding-layout {
    display: grid;
    grid-template-columns: minmax(280px, 380px) 1fr;
    gap: 24px;
    align-items: start;
  }
  .branding-form {
    padding: 24px;
  }
  .branding-label {
    display: block;
    margin: 0 0 8px;
    font-size: 0.85rem;
    font-weight: 600;
  }
  .branding-colour {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 20px 0;
  }
  .branding-colour input {
    width: 48px;
    height: 36px;
    border: 0;
    background: none;
    cursor: pointer;
  }
  .branding-actions {
    margin-top: 24px;
  }
  @media (max-width: 960px) {
    .branding-layout {
      grid-template-columns: 1fr;
    }
  }
</style>
