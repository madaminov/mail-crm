<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    value: unknown;
}>();

type Kind = 'key' | 'string' | 'number' | 'literal' | 'plain';

const json = computed(() => JSON.stringify(props.value, null, 2) ?? 'null');

// Простая подсветка без v-html: разбиваем JSON на токены
const tokens = computed(() => {
    const result: { text: string; kind: Kind }[] = [];
    const pattern = /("(?:\\.|[^"\\])*")(\s*:)?|\b(true|false|null)\b|(-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)/g;
    let last = 0;

    for (const match of json.value.matchAll(pattern)) {
        const index = match.index ?? 0;

        if (index > last) result.push({ text: json.value.slice(last, index), kind: 'plain' });

        if (match[1]) {
            result.push({ text: match[1], kind: match[2] ? 'key' : 'string' });
            if (match[2]) result.push({ text: match[2], kind: 'plain' });
        } else if (match[3]) {
            result.push({ text: match[3], kind: 'literal' });
        } else {
            result.push({ text: match[4], kind: 'number' });
        }

        last = index + match[0].length;
    }

    if (last < json.value.length) result.push({ text: json.value.slice(last), kind: 'plain' });

    return result;
});

const colors: Record<Kind, string> = {
    key: 'text-[#A5A1FF]',
    string: 'text-[#86EFAC]',
    number: 'text-[#FDBA74]',
    literal: 'text-[#F9A8D4]',
    plain: '',
};
</script>

<template>
    <pre
        class="m-0 overflow-x-auto p-5 font-mono text-[13px] leading-[1.7] text-[#D4D4E2]"
    ><code><span v-for="(token, i) in tokens" :key="i" :class="colors[token.kind]">{{ token.text }}</span></code></pre>
</template>
