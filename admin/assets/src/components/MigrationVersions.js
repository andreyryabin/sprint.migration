import {ajax} from "main.core";
import {colorbind, colorize, extractResponse, getMessage, progressMessage, showContextMenu} from "../helpers";

import {StringField} from '../fields/StringField';
import {SelectField} from '../fields/SelectField';

const STATUS_INSTALLED = 'installed';
const STATUS_NEW = 'new';
const STATUS_UNKNOWN = 'unknown';

const ACTION_UP = 'up';
const ACTION_DOWN = 'down';

export const MigrationVersions = {
    components: {
        StringField,
        SelectField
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
        otherConfigs: {
            type: Array,
            default: () => ([])
        },
        webdir: {
            type: String,
            default: ''
        },
        lang: {
            type: String,
            default: ''
        },
        site: {
            type: String,
            default: ''
        },
    },

    data() {
        return {
            loading: false,
            running: false,
            working: false,
            replay: {},
            versions: [],
            messages: [],
            progress: [],
            storage: {search: '', view: 'actual', output: 'normal'},
            variants: {
                actual: getMessage('TOGGLE_ACTUAL'),
                all: getMessage('TOGGLE_LIST'),
                new: getMessage('TOGGLE_NEW'),
                installed: getMessage('TOGGLE_INSTALLED'),
                unknown: getMessage('TOGGLE_UNKNOWN'),
                tag: getMessage('TOGGLE_TAG'),
                exchange: getMessage('TOGGLE_EXCHANGE'),
                modified: getMessage('TOGGLE_MODIFIED'),
                older: getMessage('TOGGLE_OLDER'),
            },
            outputVariants: {
                normal: getMessage('OUTPUT_NORMAL'),
                quiet: getMessage('OUTPUT_QUIET'),
                silent: getMessage('OUTPUT_SILENT'),
            }
        };
    },

    created() {
        this.loadStorage();

        this.refreshVersions();
    },

    computed: {
        summaryCount() {
            let summary = {'new': 0, 'installed': 0, 'unknown': 0};
            this.versions.forEach(({status}) => {
                if (status === STATUS_NEW) summary.new++;
                if (status === STATUS_INSTALLED) summary.installed++;
                if (status === STATUS_UNKNOWN) summary.unknown++;
            });
            return summary;
        },
        messagesCount() {
            return this.messages.length;
        },
        versionsCount() {
            return this.versions.length;
        },
    },

    watch: {
        versionsCount: {
            handler(newValue, oldValue) {
                if (newValue > oldValue) {
                    this.$nextTick(() => {
                        const div = this.$refs.migration_list;
                        if (div) div.scrollTop = div.scrollHeight;
                    });
                }
            }
        },
        messagesCount: {
            handler() {
                this.$nextTick(() => {
                    const div = this.$refs.migration_log;
                    if (div) div.scrollTop = div.scrollHeight;
                });
            }
        },

    },
    methods: {
        progressMessage,
        colorize,
        colorbind,
        getMessage,

        loadStorage() {
            try {
                let obj = JSON.parse(
                    localStorage.getItem('sprint_migration_versions_' + this.config)
                ) ?? {};
                this.storage.search = obj.search ?? '';
                this.storage.view = obj.view ?? 'actual';
                this.storage.output = obj.output ?? this.output;
            } catch {

            }
        },

        saveStorage() {
            localStorage.setItem('sprint_migration_versions_' + this.config, JSON.stringify(this.storage));
        },

        saveStorageAndRefresh() {
            this.saveStorage();
            this.refreshVersions();
        },

        execAction(action, payload) {
            if (action !== 'execVersion') this.loading = true;
            return Promise.resolve(ajax.runAction(
                'sprint:migration.controller.versioncontroller.' + action,
                {
                    data: payload,
                    getParameters: {config: this.config, lang: this.lang, output: this.storage.output}
                }
            )).then((response) => {
                extractResponse(response, this.messages, this.progress);
                return response.data;
            }).catch((response) => {
                extractResponse(response, this.messages, this.progress);
                throw response;
            }).finally(() => {
                if (action !== 'execVersion') this.loading = false;
            });
        },

        refreshVersions() {
            this.execAction('refreshVersions', {
                filter: {search: this.storage.search, view: this.storage.view}
            }).then((data) => {
                this.versions = data.versions || [];
            }).catch(() => {
            });

        },

        async execVersion(version, action, params, settag) {
            if (this.working) {
                return false;
            }

            this.running = true;
            this.working = true;
            this.replay = {version, action, params, settag};

            let data;
            try {
                do {
                    if (!this.running) {
                        return false;
                    }
                    data = await this.execAction('execVersion', {
                        version,
                        action,
                        params: this.replay.params,
                        settag: this.replay.settag
                    });

                    this.replay.params = data.params;
                } while (data.restart);

                if (data.success) {
                    this.replay = {};
                    this.pickVersion(data.meta);
                }
                return data.success;

            } catch {
                return false;
            } finally {
                this.working = false;
                this.running = false;
            }
        },

        async execAll(action, settag) {
            for (const version of this.getVersionsByAction(action)) {
                const success = await this.execVersion(version, action, {}, settag);
                if (!success) {
                    return false;
                }
            }
            return true;
        },

        getVersionsByAction(action) {
            if (action === ACTION_DOWN) {
                return this.versions
                    .filter((item) => item.status === STATUS_INSTALLED)
                    .map((item) => item.version)
                    .reverse();
            }
            return this.versions
                .filter(item => item.status === STATUS_NEW)
                .map((item) => item.version);
        },

        getVersionsByStatus(status) {
            return this.versions
                .filter((item) => item.status === status)
                .map((item) => item.version)
        },

        getVersionNames() {
            return this.versions
                .map((item) => item.version)
        },

        pickVersion(meta) {
            if (meta && meta.version) {
                let index = this.versions.findIndex(item => item.version === meta.version);
                if (index >= 0) {
                    this.versions.splice(index, 1, meta);
                }
            }
        },

        upVersion(version) {
            this.execVersion(version, ACTION_UP, {}, '')
                .then(() => {
                });
        },

        downVersion(version) {
            this.execVersion(version, ACTION_DOWN, {}, '')
                .then(() => {
                });
        },

        replayVersion() {
            if (this.running) {
                this.running = false;
                return;
            }

            if (this.replay && this.replay.version) {
                this.execVersion(
                    this.replay.version,
                    this.replay.action,
                    this.replay.params,
                    this.replay.settag
                ).then(() => {
                });
            }
        },

        upAll() {
            if (confirm('Confirm install migrations')) {
                this.execAll(ACTION_UP, '')
                    .then(() => {
                        this.refreshVersions();
                    });
            }
        },

        downAll() {
            if (confirm('Confirm rollback migrations')) {
                this.execAll(ACTION_DOWN, '')
                    .then(() => {
                        this.refreshVersions();
                    });
            }
        },

        upAllWithTag() {
            let settag = prompt('Set migrations tag');
            if (settag) {
                this.execAll(ACTION_UP, settag)
                    .then(() => {
                        this.refreshVersions();
                    });
            }
        },


        markVersion(version, status) {
            this.execAction('markVersion', {
                version: version,
                status: status,
            }).then((data) => {
                this.pickVersion(data.meta);
            }).catch(() => {
            });
        },

        setVersionTag(version, defaultTag) {
            let settag = prompt('Set migration tag', defaultTag);
            if (settag || settag === '') {
                this.execAction('setVersionTag', {
                    version: version,
                    settag: settag
                }).then((data) => {
                    this.pickVersion(data.meta);
                }).catch(() => {
                });
            }
        },

        setAllTag() {
            let installed = this.getVersionsByStatus(STATUS_INSTALLED);
            if (installed.length <= 0) {
                return;
            }

            let settag = prompt('Set migrations tag', '');
            if (settag) {
                this.execAction('setAllTag', {
                    versions: installed,
                    settag: settag
                }).then(() => {
                    this.refreshVersions();
                }).catch(() => {
                });
            }
        },

        moveVersion(version, toConfig) {
            this.execAction('moveVersion', {
                version: version,
                toConfig: toConfig,
            }).then(() => {
                this.refreshVersions();
            }).catch(() => {
            });
        },

        moveAll(toConfig) {
            if (confirm('Confirm move migrations')) {
                this.execAction('moveAll', {
                    versions: this.getVersionNames(),
                    toConfig: toConfig
                }).then(() => {
                    this.refreshVersions();
                }).catch(() => {
                });
            }
        },

        deleteVersion(version) {
            if (confirm('Confirm delete migration file')) {
                this.execAction('deleteVersion', {
                    version: version,
                }).then(() => {
                    this.refreshVersions();
                }).catch(() => {
                });
            }
        },

        makeCommonMenu(e) {
            let menu = [];

            menu.push({
                TEXT: getMessage('UP_START_WITH_TAG'),
                ONCLICK: () => this.upAllWithTag(),
            });
            menu.push({
                TEXT: getMessage('DOWN_START'),
                ONCLICK: () => this.downAll(),
            });

            if (this.summaryCount.installed > 0) {
                menu.push({
                    TEXT: getMessage('SET_TAG_ALL'),
                    ONCLICK: () => this.setAllTag(),
                });
            }
            if (this.otherConfigs.length > 0) {
                menu.push({
                    TEXT: getMessage('MOVE_TO'),
                    MENU: this.otherConfigs.map((otherConfig) => ({
                        TEXT: otherConfig.title,
                        ONCLICK: () => this.moveAll(otherConfig.name)
                    })),
                });
            }

            showContextMenu(e.target, menu);
        },

        makeVersionMenu(e, item) {
            let menu = [];

            if (!this.readonly && item.status === STATUS_NEW) {
                menu.push({
                    TEXT: getMessage('VERSION_UP'),
                    ONCLICK: () => this.upVersion(item.version),
                });
                menu.push({SEPARATOR: 'Y'});
                menu.push({
                    TEXT: getMessage('MARK_AS_INSTALLED'),
                    ONCLICK: () => this.markVersion(item.version, STATUS_INSTALLED),
                });
            }

            if (!this.readonly && item.status === STATUS_INSTALLED) {
                menu.push({
                    TEXT: getMessage('VERSION_DOWN'),
                    ONCLICK: () => this.downVersion(item.version),
                });
                menu.push({SEPARATOR: 'Y'});
                menu.push({
                    TEXT: getMessage('SET_TAG'),
                    ONCLICK: () => this.setVersionTag(item.version, item.tag),
                });
                menu.push({
                    TEXT: getMessage('MARK_AS_NEW'),
                    ONCLICK: () => this.markVersion(item.version, STATUS_NEW),
                });
            }

            if (!this.readonly && item.status === STATUS_UNKNOWN) {
                menu.push({
                    TEXT: getMessage('SET_TAG'),
                    ONCLICK: () => this.setVersionTag(item.version, item.tag),
                });
            }

            if (item.status !== STATUS_UNKNOWN && this.webdir) {
                menu.push({
                    TEXT: getMessage('VIEW_FILE'),
                    LINK: '/bitrix/admin/fileman_file_view.php?' + (new URLSearchParams({
                        lang: this.lang,
                        site: this.site,
                        path: this.webdir + '/' + item.version + '.php',
                    })).toString(),
                });
            }

            if (!this.readonly && this.otherConfigs.length > 0) {
                menu.push({
                    TEXT: getMessage('MOVE_TO'),
                    MENU: this.otherConfigs.map((otherConfig) => ({
                        TEXT: otherConfig.title,
                        ONCLICK: () => this.moveVersion(item.version, otherConfig.name)
                    })),
                });
            }

            if (!this.readonly) {
                menu.push({SEPARATOR: 'Y'});
                menu.push({
                    TEXT: getMessage('DELETE'),
                    ONCLICK: () => this.deleteVersion(item.version),
                });
            }

            if (menu.length > 0) {
                showContextMenu(e.target, menu);
            }
        },

    },
    template: `
      <div>
        <div class="sp-table">
          <div class="sp-row2">
            <div class="sp-col">
              <div :class="{'sp-filter':true,'sp-disabled':working }">
                <StringField
                    v-model:value="storage.search"
                    :placeholder="getMessage('SEARCH_VERSION')"
                    @press-enter="saveStorageAndRefresh"
                />
                <SelectField
                    v-model:value="storage.view"
                    :options="variants"
                    @update:value="saveStorageAndRefresh"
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
            </div>
            <div class="sp-col">
              <div class="sp-flex-between">
                <SelectField
                    v-model:value="storage.output"
                    :options="outputVariants"
                    :title="getMessage('OUTPUT_MODE')"
                    @update:value="saveStorage"
                />
                <div class="sp-summary">
                  <span
                      v-if="loading"
                      class="sp-wait"
                      v-text="getMessage('WAIT_TEXT')"
                  />
                  {{ getMessage('SUMMARY_NEW') }}:
                  <span
                      class="sp-label sp-label-red"
                      v-text="summaryCount.new"
                  />
                  {{ getMessage('SUMMARY_INSTALLED') }}:
                  <span
                      class="sp-label sp-label-green"
                      v-text="summaryCount.installed"
                  />
                </div>
              </div>
            </div>
          </div>
          <div class="sp-row2">
            <div class="sp-col sp-col-p0 sp-white">
              <div class="sp-migration_list" ref="migration_list">
                <table v-if="versions.length > 0" class="sp-migration_table">
                  <tr v-for="item in versions" :key="item.version">
                    <td class="sp-migration_table_buttons">
                    <span
                        :class="{'adm-btn': true, 'sp-disabled':working}"
                        v-text="'&equiv;'"
                        @click="makeVersionMenu($event, item)"
                    />
                    </td>
                    <td class="sp-migration_table_content">
                      <div v-bind="colorbind(item.status)" v-text="item.version"/>
                      <div v-if="item.file_status" v-text="item.file_status" class="sp-v-file"/>
                      <div v-if="item.record_status" v-text="item.record_status" class="sp-v-record"/>
                      <div v-if="item.tag_status" v-html="colorize(item.tag_status)" class="sp-v-tag"/>
                      <div v-if="item.labels" v-html="colorize(item.labels)" class="sp-v-labels"/>
                      <div v-if="item.description" v-html="colorize(item.description)" class="sp-v-desc"/>
                    </td>
                  </tr>
                </table>
              </div>
            </div>
            <div class="sp-col sp-col-p0">
              <div class="sp-migration_log" ref="migration_log">
                <div
                    v-for="(item, index) in messages"
                    :key="index"
                    v-bind="colorbind(item.type)"
                    v-html="colorize(item.message)"
                />
              </div>
            </div>
          </div>
        </div>
        <div v-if="!readonly" class="sp-table">
          <div class="sp-row2">
            <div class="sp-col">
              <input
                  :value="getMessage('UP_START')"
                  :class="['adm-btn-green']"
                  :disabled="(working || summaryCount.new === 0)"
                  type="button"
                  @click="upAll"
              />
              <span
                  :class="{'adm-btn': true,'sp-disabled':working }"
                  v-text="'&equiv;'"
                  @click="makeCommonMenu($event)"
              />
              <span
                  v-if="working"
                  class="sp-wait"
                  v-text="getMessage('WAIT_TEXT')"
              />
            </div>
            <div class="sp-col sp-migration_buttons">
              <input
                  v-if="replay && replay.version"
                  :class="['adm-btn', 'sp-w120']"
                  :value="getMessage(running ? 'PAUSE' : 'CONTINUE')"
                  :disabled="working && !running"
                  type="button"
                  @click="replayVersion"
              />
              <span
                  v-for="(item, index) in progress"
                  :key="index"
                  class="sp-progress"
                  v-text="progressMessage(item)"
              />
            </div>
          </div>
        </div>
      </div>
    `
};
