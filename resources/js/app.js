import {createApp,h} from 'vue';import {createInertiaApp} from '@inertiajs/vue3';
createInertiaApp({title:t=>`${t} · ICAP`,resolve:n=>import.meta.glob('./Pages/*.vue',{eager:true})[`./Pages/${n}.vue`],setup({el,App,props,plugin}){createApp({render:()=>h(App,props)}).use(plugin).mount(el)},progress:{color:'#cf1530'}});
