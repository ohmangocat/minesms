import type { Plugin } from '#/global'

const pluginConfig: Plugin.PluginConfig = {
  install() {
    console.log('minesms plugin loaded')
  },
  config: {
    enable: true,
    info: {
      name: 'xjlldw/minesms',
      version: '1.0.0',
      author: 'xjlldw',
      description: '多厂商云短信插件',
    },
  },
  views: [],
}

export default pluginConfig
