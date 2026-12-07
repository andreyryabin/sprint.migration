import {ajax} from "main.core";

import {
    colorbind,
    colorize,
    extractResponse,
    getMessage,
    optionsFilter,
    optionsGroup,
    progressMessage,
} from "../helpers";

import {StringField} from '../fields/StringField';
import {TextareaField} from '../fields/TextareaField';
import {SelectField} from '../fields/SelectField';
import {CheckboxListField} from '../fields/CheckboxListField';
import {RadioListField} from '../fields/RadioListField';

export const MigrationBuilders = {
    components: {
        StringField,
        TextareaField,
        SelectField,
        CheckboxListField,
        RadioListField,
    },

    props: {
        config: {
            type: String,
            default: ''
        },
        output: {
            type: String,
            default: ''
        },
        readonly: {
            type: Boolean,
            default: false
        },
        lang: {
            type: String,
            default: ''
        },
    },

    data() {
        return {
            loading: false,
            running: false,
            working: false,
            messages: [],
            progress: [],
            builders: [],
            selected: {},
            storage: {search: '', builder: ''},
        };
    },
    created() {
        this.loadStorage();

        this.refreshBuilders().then(() => {
            this.selectBuilder(this.storage.builder);
        });
    },

    computed: {
        filtered() {
            return optionsFilter(this.storage.search, this.builders, ['name', 'title', 'group', 'note']);
        },

        grouped() {
            return optionsGroup(this.filtered, 'group');
        },

        summaryLabel() {
            if (this.filtered.length !== this.builders.length) {
                return this.filtered.length + ' / ' + this.builders.length
            }
            return this.builders.length;
        },
    },
    methods: {
        getMessage,
        progressMessage,
        colorize,
        colorbind,

        loadStorage() {
            try {
                let obj = JSON.parse(
                    localStorage.getItem('sprint_migrations_builders_' + this.config)
                ) ?? {};
                this.storage.builder = obj.builder ?? '';
                this.storage.search = obj.search ?? '';
            } catch {

            }
        },

        saveStorage() {
            localStorage.setItem('sprint_migrations_builders_' + this.config, JSON.stringify(this.storage));
        },

        saveStorageAndRefresh() {
            this.saveStorage();
            this.refreshBuilders();
        },

        execAction(action, payload) {
            return Promise.resolve(ajax.runAction(
                'sprint:migration.controller.BuilderController.' + action,
                {data: payload, getParameters: {config: this.config, lang: this.lang, output: this.output}}
            )).then((response) => {
                extractResponse(response, this.messages, this.progress);
                return response.data;
            }).catch((response) => {
                extractResponse(response, this.messages, this.progress);
                throw response;
            });
        },

        refreshBuilders() {
            this.loading = true;
            return this.execAction('refreshBuilders', {})
                .then((data) => {
                    this.builders = data.builders || [];
                    return true;
                }).catch(() => {
                    return false;
                }).finally(() => {
                    this.loading = false;
                });
        },

        async execBuilder() {
            if (this.working || !this.selected || !this.selected.name) {
                return false;
            }

            this.running = true;
            this.working = true;

            let data;
            try {
                do {
                    if (!this.running) {
                        return false;
                    }

                    data = await this.execAction('execBuilder', {
                        name: this.selected.name,
                        params: this.selected.params,
                    });

                    this.selected.params = data.params;
                    this.selected.fields = data.fields;

                } while (data.restart)

                return data.success;
            } catch {
                return false;
            } finally {
                this.working = false;
                this.running = false;
            }
        },

        replayBuilder() {
            if (this.running) {
                this.running = false;
                return;
            }

            this.execBuilder()
                .then(() => {
                });
        },

        selectBuilder(name) {
            const item = this.builders.find(item => item.name === name);
            if (item && !this.working) {
                /*Object.assign нельзя item.params будут переданы по ссылке*/
                this.selected = JSON.parse(JSON.stringify(item));
                this.messages = [];
                this.progress = [];
                this.storage.builder = name;
                this.saveStorage();
            }
        },
    },
    template: `
      <div>
        <div class="sp-table">
          <div class="sp-row">
            <div class="sp-col">
              <div class="sp-flex-between">
                <div :class="{'sp-filter':true,'sp-disabled':working }">
                  <StringField
                      v-model:value="storage.search"
                      :placeholder="getMessage('SEARCH_BUILDER')"
                      @press-enter="saveStorageAndRefresh"
                  />
                  <div>
                    <input
                        :value="getMessage('SEARCH_BUTTON')"
                        class="adm-btn"
                        type="button"
                        @click="saveStorageAndRefresh"
                    />
                  </div>
                </div>
                <div class="sp-summary">
                  <span
                      v-if="loading"
                      class="sp-wait"
                      v-text="getMessage('WAIT_TEXT')"
                  />
                  {{ getMessage('SUMMARY_BUILDERS') }}:
                  <span
                      class="sp-label"
                      v-text="summaryLabel"
                  />
                </div>
              </div>
            </div>
          </div>
          <div class="sp-row2">
            <div class="sp-col sp-col-p0">
              <div class="sp-builder_list" ref="builder_list">
                <div
                    v-for="(groupItems, groupName) in grouped"
                    :key="groupName"
                    class="sp-builder_group"
                >
                  <div
                      class="sp-builder_caption"
                      v-text="groupName"
                  />
                  <div
                      v-for="item in groupItems"
                      :key="item.name"
                      :class="{'sp-builder_title': true, 'sp-active': selected && selected.name===item.name}"
                      @click="selectBuilder(item.name)"
                      v-html="colorize(item.title)"
                  />
                </div>
              </div>
            </div>
            <div class="sp-col sp-col-p0 sp-relative">
              <div class="sp-sticky sp-builder_sticky">
                <div v-if="selected && selected.name" class="sp-builder_form">
                  <div
                      v-html="colorize(selected.title)"
                      class="sp-builder-title"
                  />
                  <div
                      v-if="selected.note"
                      class="sp-builder-note"
                      v-html="colorize(selected.note)"
                  />
                  <div
                      v-for="field in selected.fields"
                      :key="selected.name +':'+ field.code"
                      :class="{'sp-disabled':working || this.readonly}"
                  >
                    <div
                        v-if="field.title"
                        :class="{'sp-field-required': field.required}"
                        v-html="colorize(field.title)"
                    />
                    <component
                        v-if="field.component"
                        :is="field.component"
                        v-model:value="selected.params[field.code]"
                        v-bind="field.props"
                    />
                    <div
                        v-if="field.note"
                        v-html="colorize(field.note)"
                    />
                  </div>
                  <div
                      v-if="selected.enabled && !this.readonly"
                      class="sp-builder_buttons"
                  >
                    <input
                        :class="['adm-btn-green','sp-w120']"
                        :value="getMessage(running ? 'PAUSE' : 'BUILDER_NEXT')"
                        :disabled="working && !running"
                        type="button"
                        @click="replayBuilder"
                    />
                    <span
                        v-if="working"
                        class="sp-wait"
                        v-text="getMessage('WAIT_TEXT')"
                    />
                    <span
                        v-for="(item, index) in progress"
                        :key="index"
                        class="sp-progress"
                        v-text="progressMessage(item)"
                    />
                  </div>
                </div>
                <div class="sp-builder_log">
                  <div
                      v-for="(item, index) in messages"
                      :key="index"
                      v-bind="colorbind(item.type)"
                      v-text="item.message"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    `
};
