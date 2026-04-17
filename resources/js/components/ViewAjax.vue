<template>
  <div class="inline-block">
    <button 
      @click="openModal" 
      class="border-2 border-black bg-yellow-400 px-4 py-2 font-bold uppercase tracking-wider shadow-[4px_4px_0_0_rgba(0,0,0,1)] transition-all hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-none"
    >
      View (Ajax)
    </button>

    <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm">
      <div class="relative w-full max-w-lg border-4 border-black bg-white p-8 shadow-[10px_10px_0_0_rgba(0,0,0,1)]">
        
        <button @click="isOpen = false" class="absolute right-4 top-4 font-black text-2xl">X</button>

        <div v-if="loading" class="text-center font-bold">Loading data...</div>

        <div v-else>
          <h2 class="mb-4 text-3xl font-black uppercase underline decoration-yellow-400">{{ post.title }}</h2>
          
          <div class="space-y-4 font-medium">
            <p class="border-l-4 border-black pl-4 italic">{{ post.description }}</p>
            
            <div class="mt-6 border-2 border-black bg-purple-100 p-4">
              <p><strong>Author:</strong> {{ post.username }}</p>
              <p><strong>Email:</strong> {{ post.useremail }}</p>
            </div>
          </div>
        </div>

        <button 
          @click="isOpen = false" 
          class="mt-8 w-full border-2 border-black bg-black py-2 font-bold text-white shadow-[4px_4px_0_0_rgba(255,255,255,0.5)] active:translate-y-1"
        >
          CLOSE
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  props: ['id'], 
  
  data() {
    return {
      isOpen: false,
      loading: false,
      post: {}
    }
  },

  methods: {
    async openModal() {
      this.isOpen = true;
      this.loading = true;

      try {
        // Corrected URL to match your web.php route: /posts/show/{id}
        const response = await axios.get(`/posts/show/${this.id}`);
        this.post = response.data;
      } catch (error) {
        console.error("Error fetching data:", error);
        alert("Could not fetch post details.");
      } finally {
        this.loading = false;
      }
    }
  }
}
</script>