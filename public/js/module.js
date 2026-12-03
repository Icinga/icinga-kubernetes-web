// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

(function (Icinga) {

    "use strict";

    /**
     * Get the keys held by data-suspend-autorefresh of the given container
     *
     * @param {Element} container
     *
     * @return {string[]}
     */
    function getSuspendKeys(container) {
        return (container.dataset.suspendAutorefresh || '').split(' ').filter(Boolean);
    }

    Icinga.Kubernetes = {
        /**
         * Suspend the auto-refresh of the given element's container on behalf of the given key
         *
         * Every suspender uses its own key, so it can only lift its own suspension and not one of others.
         *
         * @param {Element} element
         * @param {string} key
         *
         * @return {?Element} The container
         */
        disableAutorefresh(element, key) {
            const container = element.closest('.container');
            if (container === null) {
                return null;
            }

            const keys = getSuspendKeys(container);
            if (! keys.includes(key)) {
                keys.push(key);
                container.dataset.suspendAutorefresh = keys.join(' ');
            }

            return container;
        },

        /**
         * Lift the suspension of the auto-refresh of the given element's container held by the given key
         *
         * The auto-refresh is only enabled again once no key holds a suspension anymore.
         *
         * @param {Element} element
         * @param {string} key
         */
        enableAutorefresh(element, key) {
            const container = element.closest('.container');
            if (container === null) {
                return;
            }

            const keys = getSuspendKeys(container);
            if (! keys.includes(key)) {
                return;
            }

            const remaining = keys.filter(k => k !== key);
            if (remaining.length > 0) {
                container.dataset.suspendAutorefresh = remaining.join(' ');
            } else {
                delete container.dataset.suspendAutorefresh;
            }
        }
    };

    class IcingaKubernetes extends Icinga.EventListener {
        constructor(icinga) {
            super(icinga);

            // MutationObserver

            this.on('rendered', '#main > .container', this.onRendered, this);
            this.on('column-moved', this.onColumnMoved, this);
        }

        onColumnMoved(event, sourceId) {
            // The logs moved to another column, but the suspension stayed on the column they were moved out of
            const source = document.getElementById(sourceId);
            if (source !== null) {
                Icinga.Kubernetes.enableAutorefresh(source, 'logs');
            }

            Icinga.Kubernetes.enableAutorefresh(event.target, 'logs');
            for (let logs of event.target.querySelectorAll('.logs > [data-logs-url]')) {
                if (document.activeElement === logs || Math.abs(logs.scrollTop) >= 1) {
                    Icinga.Kubernetes.disableAutorefresh(logs, 'logs');
                }
            }
        }

        onRendered(event, autorefresh, scripted, autosubmit) {
            let rgbColor = window.getComputedStyle(event.target).getPropertyValue('color');
            let rgbaColor = rgbColor.replace('rgb', 'rgba').replace(')', ', 0.2)');

            let lineCharts = event.target.querySelectorAll('.line-chart');
            let lineChartMinifieds = event.target.querySelectorAll('.line-chart-minified');
            let doughnutCharts = event.target.querySelectorAll('.doughnut-chart');
            let doughnutChartStates = event.target.querySelectorAll('.doughnut-chart-states');
            let doughnutChartRequestLimits = event.target.querySelectorAll('.doughnut-chart-request-limit');

            let _this = event.data.self;

            // If the whole container or the logs were rendered, the new content replaced any logs the auto-refresh was
            // suspended for, and new logs start unscrolled. Other partial renders leave the logs and their scroll as is.
            if (event.target.matches('.container') || event.target.querySelector('.logs') !== null) {
                Icinga.Kubernetes.enableAutorefresh(event.target, 'logs');
            }

            for (let logs of event.target.querySelectorAll('.logs > [data-logs-url]')) {
                let focused = false;
                let toggleAutorefresh = () => {
                    // The container is looked up each time, as the logs move to another one if a column is moved
                    if (focused || Math.abs(logs.scrollTop) >= 1) {
                        Icinga.Kubernetes.disableAutorefresh(logs, 'logs');
                    } else {
                        // The next auto-refresh renders only the latest chunks again, which discards the older ones
                        // loaded on scroll up. They have to be fetched again if the user scrolls up once more.
                        Icinga.Kubernetes.enableAutorefresh(logs, 'logs');
                    }
                };

                logs.addEventListener('focus', () => {
                    focused = true;
                    toggleAutorefresh();
                });
                logs.addEventListener('blur', () => {
                    focused = false;
                    toggleAutorefresh();
                });

                // Only load once when reaching the top, not on every scroll event while being there
                let wasNearTop = false;
                logs.addEventListener('scroll', () => {
                    let nearTop = _this.isNearTop(logs);
                    if (nearTop && ! wasNearTop) {
                        _this.loadOlderLogs(logs);
                    }

                    wasNearTop = nearTop;
                    toggleAutorefresh();
                }, {passive: true});

                _this.loadOlderLogs(logs);
            }

            for (let lineChart of lineCharts) {
                let labelTimestamps = lineChart.dataset.labels.split(', ');
                let labels = [];
                let datasets = [];

                for (let labelTimestamp of labelTimestamps) {
                    labels.push(new Date(Number(labelTimestamp)).toLocaleTimeString('it-IT', {
                        hour: '2-digit',
                        minute: '2-digit'
                    }));

                }
                for (let i in lineChart.dataset.values.split('; ')) {
                    let dataStrings = lineChart.dataset.values.split('; ')[i].split(', ');
                    let data = [];

                    for (let dataString of dataStrings) {
                        if (dataString === '') {
                            data.push(NaN);
                        } else {
                            data.push(dataString);
                        }
                    }

                    datasets.push({
                        label: lineChart.dataset.label.split('; ')[i],

                        data: data,
                        borderWidth: 1,
                        borderColor: lineChart.dataset.color.split('; ')[i],
                        fill: true,
                        backgroundColor: lineChart.dataset.color.split('; ')[i] + 'bf',
                        tension: 0.1,
                    });
                }

                new Chart(lineChart, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: datasets
                    },
                    options: {
                        elements: {
                            point: {
                                radius: 0,
                            },
                        },
                        plugins: {
                            legend: {
                                labels: {
                                    color: rgbColor,
                                }
                            },
                        },
                        animation: false,
                        scales: {
                            x: {
                                grid: {
                                    color: rgbaColor,
                                },
                                ticks: {
                                    maxTicksLimit: 12,
                                    minRotation: 45,
                                    maxRotation: 45,
                                    color: rgbColor,
                                },
                            },
                            y: {
                                grid: {
                                    color: rgbaColor,
                                },
                                ticks: {
                                    maxTicksLimit: 5,
                                    color: rgbColor,
                                },
                            },
                        },
                    },
                });
            }

            for (let lineChartMinified of lineChartMinifieds) {
                let labelTimestamps = lineChartMinified.dataset.labels.split(', ');
                let labels = [];

                for (let labelTimestamp of labelTimestamps) {
                    labels.push(new Date(Number(labelTimestamp)).toLocaleTimeString('it-IT', {hour: '2-digit', minute: '2-digit'}));
                }

                new Chart(lineChartMinified, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: lineChartMinified.dataset.values.split(', '),
                            borderWidth: 1,
                            borderColor: lineChartMinified.dataset.color,
                            fill: true,
                            backgroundColor: lineChartMinified.dataset.color + '9f',
                            tension: 0.1,
                        }],
                    },
                    options: {
                        plugins: {
                            legend: {
                                display: false,
                            },
                        },
                        elements: {
                            point: {
                                radius: 0,
                            },
                        },
                        animation: false,
                        scales: {
                            x: {
                                display: false,
                            },
                            y: {
                                ticks: {
                                    maxTicksLimit: 2,
                                },
                            },
                        },
                    },
                });
            }

            for (let doughnutChart of doughnutCharts) {
                new Chart(doughnutChart, {
                    type: 'doughnut',
                    data: {
                        labels: doughnutChart.dataset.labels.split(', '),
                        datasets: [
                            {
                                label: 'Test',
                                data: doughnutChart.dataset.values.split(', '),
                                backgroundColor: doughnutChart.dataset.colors.split(', '),
                                borderWidth: 0,
                            }
                        ],
                    },
                    options: {
                        animation: false,
                    },
                });
            }

            for (let doughnutChartState of doughnutChartStates) {
                let percentage = doughnutChartState.dataset.value;
                let color;

                if (percentage > 0.7) {
                    color = doughnutChartState.dataset.colors.split(', ')[2];
                } else if (percentage > 0.5) {
                    color = doughnutChartState.dataset.colors.split(', ')[1];
                } else {
                    color = doughnutChartState.dataset.colors.split(', ')[0];
                }

                new Chart(doughnutChartState, {
                    type: 'doughnut',
                    data: {
                        labels: ["Empty", doughnutChartState.dataset.label, "Fill"],
                        datasets: [
                            {
                                data: [2 / 3, 0.5, 0.2, 0.3],
                                borderWidth: 0,
                                backgroundColor: [
                                    '#0000',
                                    doughnutChartState.dataset.colors.split(', ')[0],
                                    doughnutChartState.dataset.colors.split(', ')[1],
                                    doughnutChartState.dataset.colors.split(', ')[2],
                                ],
                                weight: 1.5,
                            },
                            {
                                data: [1],
                                backgroundColor: [
                                    '#0000',
                                ],
                                borderWidth: 0,
                                weight: 0.5,
                            },
                            {
                                data: [2 / 3, percentage, 1 - percentage],
                                borderWidth: 0,
                                backgroundColor: [
                                    '#0000',
                                    color,
                                    '#aaaaaa3f'
                                ],
                                weight: 6,
                            }
                        ],
                    },
                    options: {
                        animation: false,
                        rotation: 360 * 0.3,
                        cutout: '50%',
                        plugins: {
                            legend: {
                                display: false,
                                labels: {
                                    generateLabels: (chart) => {
                                        const legends = [];
                                        const {data} = chart;
                                        data.labels.forEach((label, index) => {
                                            if (label !== 'Empty' && label !== 'Fill') {
                                                legends.push({
                                                    text: label,
                                                    fillStyle: data.datasets[0].backgroundColor[index],
                                                    hidden: false,
                                                });
                                            }
                                        });

                                        return legends;
                                    }
                                }
                            },
                            tooltip: {
                                enabled: false,
                            },
                        },
                        hover: {
                            mode: null,
                        },
                    },
                    // plugins: [noData2],
                });

            }

            for (let doughnutChartRequestLimit of doughnutChartRequestLimits) {

                let request = doughnutChartRequestLimit.dataset.request;
                let limit = doughnutChartRequestLimit.dataset.limit;
                let real = doughnutChartRequestLimit.dataset.real;
                let realColor = doughnutChartRequestLimit.dataset.realColor;

                new Chart(doughnutChartRequestLimit, {
                        type: "doughnut",
                        data: {
                            datasets: [


                                {
                                    borderWidth: 0,
                                    backgroundColor: ["#0000", "#44d982", "#aaaaaa3f"],
                                    data: [2 / 3 * limit, request, limit - request],
                                    thickness: [[80, 90]],
                                    weight: 5,
                                },
                                {
                                    borderWidth: 0,
                                    backgroundColor: ["#0000"],
                                    data: [1],
                                    weight: 0.5,
                                },
                                {
                                    borderWidth: 0,
                                    backgroundColor: ["#0000", realColor, "#aaaaaa3f"],
                                    data: [2 / 3 * limit, real, limit - real],
                                    weight: 15,
                                },
                                {
                                    borderWidth: 0,
                                    backgroundColor: ["#0000"],
                                    data: [1],
                                    weight: 0.5,
                                },
                                {
                                    borderWidth: 0,
                                    backgroundColor: ["#0000", "#7eadff", "#aaaaaa3f"],
                                    data: [2 / 3 * limit, limit, 0],
                                    weight: 5,
                                },
                            ],
                        },
                        options: {
                            plugins: {
                                tooltip: {
                                    enabled: false,
                                },
                            },
                            cutout: "40%",
                            hover: {
                                mode: null,
                            },
                            rotation: 360 * 0.3,
                        },
                        // plugins: [noData2],
                    }
                );
            }
        }

        /**
         * Whether the logs are scrolled near the top
         *
         * @param {HTMLElement} logs
         *
         * @returns {boolean}
         */
        isNearTop(logs) {
            // A detached or hidden box has no dimensions and would always appear near the top, loading all chunks
            if (! logs.isConnected || logs.clientHeight === 0) {
                return false;
            }

            // scrollTop is 0 at the bottom and negative upwards due to column-reverse
            return logs.scrollHeight - logs.clientHeight - Math.abs(logs.scrollTop) <= 200;
        }

        /**
         * Prepend the previous log chunk if the user scrolled near the top or the logs don't fill the box yet
         *
         * The box uses column-reverse, so it stays anchored at the bottom and prepending doesn't move the view.
         *
         * @param {HTMLElement} logs
         */
        loadOlderLogs(logs) {
            if (logs.dataset.loading || ! logs.dataset.logsBefore || ! this.isNearTop(logs)) {
                return;
            }

            logs.dataset.loading = '';
            let url = new URL(logs.dataset.logsUrl, window.location.origin);
            url.searchParams.set('before', logs.dataset.logsBefore);

            fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}})
                .then(response => {
                    if (! response.ok) {
                        throw new Error(response.statusText);
                    }

                    let before = response.headers.get('X-Logs-Before');
                    return response.text().then(text => {
                        if (before) {
                            logs.dataset.logsBefore = before;
                        } else {
                            delete logs.dataset.logsBefore;
                        }

                        if (text !== '') {
                            logs.prepend(text);
                        }
                    });
                })
                .then(() => {
                    delete logs.dataset.loading;
                    this.loadOlderLogs(logs);
                })
                .catch(error => {
                    delete logs.dataset.loading;
                    console.error('Failed to load older logs:', error);
                });
        }
    }

    Icinga.Behaviors.IcingaKubernetes = IcingaKubernetes;

})(Icinga);
