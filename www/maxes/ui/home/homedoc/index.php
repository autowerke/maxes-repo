<!DOCTYPE html>
<html lang="id">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>IAM Pusharlis</title>
	<?php include ("../../../applications/ui/ui.php"); ?>

		<body id="page-top" class="foundry-light-theme" xboset="homedoc">
			<div id="wrapper">
				<!-- Sidebar Menu MAXES -->
				<div id='sidebarmenu'></div>
				<div id="content-wrapper" class="d-flex flex-column">
					<div id="content">
						<div class="eat-toolbars"></div>
						<div class="container-fluid">
							<div class="foundry-container py-3">
								<div class="row align-items-center">
									<div class="col-md-7">
										<div class="d-flex align-items-center"> <img src="logo_iampusharlis.jpeg" alt="IAM Pusharlis Logo" class="mr-3" style="height: 35px; width: auto; object-fit: contain;">
											<div>
												<h4 class="foundry-title mb-0 font-weight-bold"> Integrated Administration Management </h4>
												<p class="foundry-subtitle text-muted mb-0"> IAM Intelligence & Knowledge Hub </p>
											</div>
										</div>
									</div>
									<div class="col-md-5 text-right">
										<div class="d-inline-flex align-items-center bg-white border rounded px-2 py-1 shadow-sm">
											<label for="globalYearFilter" class="mb-0 mr-2 text-muted font-weight-bold" style="font-size: 11px;"> <i class="fas fa-calendar-alt mr-1 text-primary"></i> Select Year: </label>
											<input type="number" id="globalYearFilter" class="form-control form-control-sm text-center font-weight-bold mr-1" value="2026" min="2000" max="2030" step="1" style="width: 75px; font-size: 12px; height: 26px;">
											<button type="button" id="applyYearBtn" class="btn btn-sm btn-primary foundry-btn font-weight-bold px-2 py-0" style="font-size: 11px; height: 26px; line-height: 1;"> OK </button>
										</div>
									</div>
								</div>
								<!-- ROW 1: KPI METRIC CARDS (DENSE GRID) -->
								<!-- ========================================================================== -->
								<!-- ROW 1: KNOWLEDGE GRAPH & DOCUMENT RECORDS STACKED BAR SIDE-BY-SIDE          -->
								<!-- ========================================================================== -->
								<div class="row  align-items-center">
									<div class="col-md-12">
										<!-- ROW 1: 5 KPI METRIC CARDS -->
										<div class="row foundry-grid-kpi mb-3">
											<!-- 1. Procedures -->
											<div class="col-xl-2 col-md-4 mb-2" style="flex: 0 0 20%; max-width: 20%;">
												<div class="card foundry-kpi-card h-100 py-1" data-kpi="procedures">
													<div class="card-body py-2">
														<div class="row no-gutters align-items-center">
															<div class="col mr-2">
																<div class="text-xs font-weight-bold text-uppercase mb-1 text-muted" style="font-size: 9px;">Procedures (SOP)</div>
																<div class="h5 mb-0 font-weight-bold text-dark" id="kpiProcCount">0</div>
															</div>
															<div class="col-auto"> <i class="fas fa-file-alt fa-2x text-secondary opacity-50"></i> </div>
														</div>
													</div>
												</div>
											</div>
											<!-- 2. Work Instructions -->
											<div class="col-xl-2 col-md-4 mb-2" style="flex: 0 0 20%; max-width: 20%;">
												<div class="card foundry-kpi-card h-100 py-1" data-kpi="workinstr">
													<div class="card-body py-2">
														<div class="row no-gutters align-items-center">
															<div class="col mr-2">
																<div class="text-xs font-weight-bold text-uppercase mb-1 text-muted" style="font-size: 9px;">Work Instr. (IK)</div>
																<div class="h5 mb-0 font-weight-bold text-dark" id="kpiWiCount">0</div>
															</div>
															<div class="col-auto"> <i class="fas fa-tasks fa-2x text-secondary opacity-50"></i> </div>
														</div>
													</div>
												</div>
											</div>
											<!-- 3. Forms (NEW) -->
											<div class="col-xl-2 col-md-4 mb-2" style="flex: 0 0 20%; max-width: 20%;">
												<div class="card foundry-kpi-card h-100 py-1" data-kpi="docform">
													<div class="card-body py-2">
														<div class="row no-gutters align-items-center">
															<div class="col mr-2">
																<div class="text-xs font-weight-bold text-uppercase mb-1 text-muted" style="font-size: 9px;">Forms (Doc Form)</div>
																<div class="h5 mb-0 font-weight-bold text-dark" id="kpiFormCount">0</div>
															</div>
															<div class="col-auto"> <i class="fas fa-file-invoice fa-2x text-secondary opacity-50"></i> </div>
														</div>
													</div>
												</div>
											</div>
											<!-- 4. Team Decrees -->
											<div class="col-xl-2 col-md-4 mb-2" style="flex: 0 0 20%; max-width: 20%;">
												<div class="card foundry-kpi-card h-100 py-1" data-kpi="teamdecree">
													<div class="card-body py-2">
														<div class="row no-gutters align-items-center">
															<div class="col mr-2">
																<div class="text-xs font-weight-bold text-uppercase mb-1 text-muted" style="font-size: 9px;">Team Decrees (SK)</div>
																<div class="h5 mb-0 font-weight-bold text-dark" id="kpiSkCount">0</div>
															</div>
															<div class="col-auto"> <i class="fas fa-users fa-2x text-secondary opacity-50"></i> </div>
														</div>
													</div>
												</div>
											</div>
											<!-- 5. Change Requests -->
											<div class="col-xl-2 col-md-4 mb-2" style="flex: 0 0 20%; max-width: 20%;">
												<div class="card foundry-kpi-card h-100 py-1" data-kpi="docticket">
													<div class="card-body py-2">
														<div class="row no-gutters align-items-center">
															<div class="col mr-2">
																<div class="text-xs font-weight-bold text-uppercase mb-1 text-muted" style="font-size: 9px;">Open Requests</div>
																<div class="h5 mb-0 font-weight-bold text-danger" id="kpiTicketCount">0</div>
															</div>
															<div class="col-auto"> <i class="fas fa-ticket-alt fa-2x text-danger opacity-50"></i> </div>
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>
								</div>
								<div class="row  align-items-center">
									<div class="col-md-12">
										<!-- ========================================================================== -->
										<!-- ROW 2: 3 CARDS SIDE-BY-SIDE (KG, DOC TYPE, OWNER TEAM)                     -->
										<!-- ========================================================================== -->
										<div class="row mb-3">
											<!-- 1. Card: Knowledge Graph ECharts -->
											<div class="col-xl-4 col-lg-4 mb-3 mb-xl-0">
												<div class="card foundry-card h-100">
													<div class="card-header foundry-card-header d-flex flex-row align-items-center justify-content-between py-2">
														<div class="d-flex align-items-center">
															<h6 class="m-0 font-weight-bold text-dark mr-2" style="font-size: 12px;">Knowledge Graph</h6>
															<!-- Dropdown Selector Manual Terintegrasi -->
															<div class="input-group input-group-sm" style="width: 160px;">
																<select id="globalManualFilter" class="form-control form-control-sm" style="font-size: 10px; height: 24px; padding: 0 4px;">
																	<!-- Dynamic options loaded via JS -->
																</select>
															</div>
														</div>
														<div class="dropdown no-arrow">
															<button class="btn btn-sm btn-link text-muted dropdown-toggle p-0" type="button" data-toggle="dropdown"> <i class="fas fa-ellipsis-v fa-sm fa-fw"></i> </button>
															<div class="dropdown-menu dropdown-menu-right shadow animated--fade-in"> <a class="dropdown-item" href="#" id="fullScreenGraphZoom">Full Screen</a> <a class="dropdown-item" href="#" id="toggleFileExplorer"><i class="fas fa-stream mr-2 text-primary"></i>File Explorer</a> </div>
														</div>
													</div>
													<div class="card-body p-2">
														<div id="knowledgeGraphChart" style="width: 100%; height: 320px;"></div>
													</div>
												</div>
											</div>
											<!-- 2. Card: Document Records by Document Type -->
											<div class="col-xl-4 col-lg-4 mb-3 mb-xl-0">
												<div class="card foundry-card h-100">
													<div class="card-header foundry-card-header d-flex flex-row align-items-center justify-content-between py-2">
														<div class="d-flex align-items-center">
															<div class="foundry-header-icon mr-1 text-primary"> <i class="fas fa-layer-group fa-xs"></i> </div>
															<h6 class="m-0 font-weight-bold text-dark" style="font-size: 12px;">Records by Doc Type</h6> </div>
													</div>
													<div class="card-body px-3 py-2">
														<!-- Mini Metric Summary -->
														<div class="row mb-2">
															<div class="col-4">
																<div class="p-1 border rounded bg-light text-center"> <span class="text-uppercase text-muted font-weight-bold" style="font-size: 8px;">Total</span>
																	<div class="h6 mb-0 font-weight-bold text-dark" style="font-size: 12px;" id="summaryTotalRecords">0</div>
																</div>
															</div>
															<div class="col-4">
																<div class="p-1 border rounded bg-green-light-soft text-center"> <span class="text-uppercase text-success font-weight-bold" style="font-size: 8px;">Active</span>
																	<div class="h6 mb-0 font-weight-bold text-success" style="font-size: 12px;" id="summaryActiveRecords">0</div>
																</div>
															</div>
															<div class="col-4">
																<div class="p-1 border rounded bg-yellow-light-soft text-center"> <span class="text-uppercase text-warning font-weight-bold text-dark-warning" style="font-size: 8px;">Progress</span>
																	<div class="h6 mb-0 font-weight-bold text-dark" style="font-size: 12px;" id="summaryInProgressRecords">0</div>
																</div>
															</div>
														</div>
														<!-- ECharts Stacked Bar Chart Container -->
														<div id="documentTypeStackedBarChart" style="width: 100%; height: 180px;"></div>
														<!-- Compact Legend -->
														<div class="d-flex justify-content-around align-items-center text-center mt-1 pt-1 border-top border-light" style="font-size: 9px;">
															<div><span class="rounded-circle mr-1" style="width:6px; height:6px; background-color:#36b37e; display:inline-block;"></span> Active</div>
															<div><span class="rounded-circle mr-1" style="width:6px; height:6px; background-color:#0065ff; display:inline-block;"></span> Inactive</div>
															<div><span class="rounded-circle mr-1" style="width:6px; height:6px; background-color:#ffab00; display:inline-block;"></span> Progress</div>
														</div>
													</div>
												</div>
											</div>
											<!-- 3. Card: Document Records by Owner Team (NEW) -->
											<div class="col-xl-4 col-lg-4">
												<div class="card foundry-card h-100">
													<div class="card-header foundry-card-header d-flex flex-row align-items-center justify-content-between py-2">
														<div class="d-flex align-items-center">
															<div class="foundry-header-icon mr-1 text-primary"> <i class="fas fa-users-cog fa-xs"></i> </div>
															<h6 class="m-0 font-weight-bold text-dark" style="font-size: 12px;">Records by Owner Team</h6> </div> <span class="badge badge-light border text-muted" style="font-size: 9px;">Top Teams</span> </div>
													<div class="card-body px-2 py-2">
														<!-- ECharts Bar Chart Container for Owner Team -->
														<div id="ownerTeamBarChart" style="width: 100%; height: 260px;"></div>
													</div>
												</div>
											</div>
										</div>
									</div>
								</div>
								<!-- ========================================================================== -->
								<!-- ROW 2: CATEGORY & STATUS DISTRIBUTION SIDE-BY-SIDE WITH DATATABLE           -->
								<!-- ========================================================================== -->
								<div class="row  align-items-center">
									<div class="col-md-12">
										<div class="row mb-3">
											<!-- Left: Category & Status Distribution Charts -->
											<div class="col-xl-4 col-lg-5 mb-3 mb-lg-0">
												<div class="card foundry-card h-100">
													<div class="card-header foundry-card-header py-2">
														<h6 class="m-0 font-weight-bold text-dark">Category & Status Distribution</h6> </div>
													<div class="card-body p-2 d-flex flex-column justify-content-between">
														<div style="height: 165px; width: 100%;">
															<div id="categoryBarChart" style="width: 100%; height: 100%;"></div>
														</div>
														<hr class="my-1 border-light">
														<div style="height: 165px; width: 100%;">
															<div id="statusDonutChart" style="width: 100%; height: 100%;"></div>
														</div>
													</div>
												</div>
											</div>
											<!-- Right: Interactive DataTable Explorer -->
											<div class="col-xl-8 col-lg-7">
												<div class="card foundry-card h-100">
													<div class="card-header foundry-card-header d-flex flex-row align-items-center justify-content-between py-2">
														<div>
															<h6 class="m-0 font-weight-bold text-dark d-inline-block mr-2">Filtered Documents Explorer</h6> <span id="currentTableContext" class="badge badge-secondary font-weight-normal">Showing: All Records</span> </div>
														<div class="foundry-table-actions">
															<!-- Datatables buttons injected here -->
														</div>
													</div>
													<div class="card-body p-2">
														<div class="table-responsive">
															<table id="foundryDataTable" class="table table-sm table-hover table-bordered display" width="100%"></table>
														</div>
													</div>
													<div class="row eatfix mt-3"
														style="
															background-image:url('../../../img/ptr_diagonal2.png');
															background-repeat:repeat;
															background-position:center;
															border-top:1px solid rgb(200,200,200);
															border-bottom:1px solid rgb(200,200,200);
															box-shadow: inset 0 0 10px rgb(200 200 200 / .9);
															
														">
														<div class="col-md-12">
															<div class="card foundry-card" style="margin:10px">
																<div class="card-header foundry-card-header d-flex flex-row align-items-center justify-content-between py-2">
																	<div class="d-flex align-items-center">
																		<div class="foundry-header-icon mr-2 text-primary"> <i class="fas fa-paperclip fa-xs"></i> </div>
																		<h6 class="m-0 font-weight-bold text-dark" style="font-size: 12px;">Document Attachments Explorer</h6> </div> <span id="selectedDocAttachmentContext" class="badge badge-light border text-muted" style="font-size: 9px;">Select a row from table above</span> </div>
																<div class="card-body p-3">
																	<!-- Area tempat list/grid attachment akan dirender via JS -->
																	<div id="documentAttachmentsContainer" class="text-center text-muted py-3" style="font-size: 11px;"> <i class="fas fa-info-circle mr-1"></i> Click any row in the table above to view the attached hardcopy files </div>
																</div>
															</div>
														</div>
														
													</div>
													<div class="row eatfix">
														<hr>
													</div>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
						<!-- Main Container Dashboard -->
					</div>
				</div>
			</div>
		</body>

</html>