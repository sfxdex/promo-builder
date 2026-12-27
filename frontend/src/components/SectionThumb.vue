<script setup>
/** 섹션 추가 팝업의 작은 미리보기 그림. 실제 이미지가 아니라 회색 박스와 선으로 모양만 보여줘요. */
defineProps({ type: { type: String, required: true } })

const KNOWN = ['main_banner', 'card_grid', 'stat_highlight', 'people_grid', 'video_three', 'image_slider', 'single_image', 'faq', 'apply_form', 'text_notice']
</script>

<template>
  <div class="thumb" :class="`thumb--${KNOWN.includes(type) ? type : 'unknown'}`" aria-hidden="true">
    <template v-if="type === 'main_banner'">
      <span class="line line--sm light"></span>
      <span class="line line--lg light"></span>
      <span class="line line--md light"></span>
      <span class="pill"></span>
    </template>

    <template v-else-if="type === 'card_grid'">
      <span class="line line--md"></span>
      <div class="row">
        <div v-for="n in 3" :key="n" class="card"><span class="dot"></span><span class="line line--full"></span><span class="line line--sm"></span></div>
      </div>
    </template>

    <template v-else-if="type === 'stat_highlight'">
      <span class="line line--md"></span>
      <div class="row">
        <div v-for="n in 3" :key="n" class="stat"><span class="number"></span><span class="line line--sm"></span></div>
      </div>
    </template>

    <template v-else-if="type === 'people_grid'">
      <span class="line line--md"></span>
      <div class="row">
        <div v-for="n in 4" :key="n" class="person"><span class="photo"></span><span class="line line--full"></span></div>
      </div>
    </template>

    <template v-else-if="type === 'video_three'">
      <span class="line line--md light"></span>
      <div class="row">
        <div v-for="n in 3" :key="n" class="video"><span class="play"></span></div>
      </div>
    </template>

    <template v-else-if="type === 'image_slider'">
      <span class="line line--md"></span>
      <div class="slider"><span class="arrow">‹</span><span class="slide"></span><span class="arrow">›</span></div>
      <div class="dots"><span v-for="n in 3" :key="n" :class="{ on: n === 1 }"></span></div>
    </template>

    <template v-else-if="type === 'single_image'">
      <div class="tall"></div>
    </template>

    <template v-else-if="type === 'faq'">
      <span class="line line--md"></span>
      <div v-for="n in 3" :key="n" class="faq"><span class="line line--lg"></span><span class="plus">+</span></div>
    </template>

    <template v-else-if="type === 'apply_form'">
      <span class="line line--md"></span>
      <span class="input"></span>
      <span class="input"></span>
      <span class="check"><span class="box"></span><span class="line line--md"></span></span>
      <span class="button"></span>
    </template>

    <template v-else-if="type === 'text_notice'">
      <span class="line line--md"></span>
      <span class="line line--full"></span>
      <span class="line line--full"></span>
      <span class="line line--lg"></span>
    </template>

    <template v-else>
      <span class="line line--md"></span>
      <span class="block"></span>
    </template>
  </div>
</template>

<style scoped>
.thumb {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 5px;
  aspect-ratio: 16 / 9;
  padding: var(--space-3);
  border-radius: var(--radius-sm);
  background: var(--bg-muted);
  overflow: hidden;
}
.thumb--main_banner,
.thumb--video_three { background: var(--color-gray-700); }

.line { display: block; height: 5px; border-radius: var(--radius-full); background: var(--color-gray-300); }
.line.light { background: var(--color-gray-400); }
.line--sm { width: 30%; }
.line--md { width: 45%; }
.line--lg { width: 70%; }
.line--full { width: 100%; }
.thumb--main_banner .line--lg { height: 8px; }

.row { display: flex; gap: 5px; width: 100%; }
.pill { width: 26%; height: 10px; margin-top: 3px; border-radius: var(--radius-full); background: var(--color-primary-500); }

.card { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 6px 4px; border-radius: 4px; background: var(--bg-surface); }
.dot { width: 12px; height: 12px; border-radius: var(--radius-full); background: var(--color-primary-200); }

.stat { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 4px; }
.number { width: 60%; height: 12px; border-radius: 3px; background: var(--color-primary-500); }

.person { flex: 1; display: flex; flex-direction: column; gap: 3px; }
.photo { aspect-ratio: 3 / 4; border-radius: 3px; background: var(--color-gray-300); }

.video { flex: 1; display: flex; align-items: center; justify-content: center; aspect-ratio: 16 / 9; border-radius: 3px; background: var(--color-gray-500); }
.play { width: 0; height: 0; border-top: 5px solid transparent; border-bottom: 5px solid transparent; border-left: 8px solid var(--color-gray-0); }

.slider { display: flex; align-items: center; gap: 4px; width: 100%; }
.slide { flex: 1; aspect-ratio: 16 / 7; border-radius: 3px; background: var(--color-gray-300); }
.arrow { color: var(--color-gray-500); font-size: var(--font-size-sm); line-height: 1; }
.dots { display: flex; gap: 3px; }
.dots span { width: 5px; height: 5px; border-radius: var(--radius-full); background: var(--color-gray-300); }
.dots span.on { background: var(--color-primary-500); }

.thumb--single_image { padding: var(--space-2) 0 0; justify-content: flex-start; }
.tall {
  width: 42%;
  height: 140%;
  border-radius: 3px 3px 0 0;
  background: repeating-linear-gradient(var(--color-gray-300) 0 22%, var(--color-gray-200) 22% 26%);
}

.faq { display: flex; align-items: center; justify-content: space-between; width: 100%; padding: 4px 6px; border-radius: 3px; background: var(--bg-surface); }
.plus { color: var(--color-gray-400); font-size: var(--font-size-sm); line-height: 1; }

.input { display: block; width: 70%; height: 9px; border: 1px solid var(--color-gray-300); border-radius: 3px; background: var(--bg-surface); }
.check { display: flex; align-items: center; justify-content: center; gap: 4px; width: 70%; }
.box { width: 7px; height: 7px; border: 1px solid var(--color-gray-400); border-radius: 2px; }
.button { width: 70%; height: 10px; border-radius: 3px; background: var(--color-primary-500); }

.block { width: 70%; height: 40%; border-radius: 3px; background: var(--color-gray-300); }
</style>
