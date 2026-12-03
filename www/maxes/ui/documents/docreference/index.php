<!DOCTYPE html>
<html>

<head>
	<title>Document References</title>
	<?php
        include ("../../../applications/ui/ui.php");
    ?>
</head>
<!-- 
  Konfigurasi MAXES:
  - xboset: Terhubung ke tabel master "docreference"
  - data-appkeynum: Primary business key "docreferencenum"
-->

<body id="page-top" xboset="docreference" data-appkeynum="docreferencenum">
	<div id="wrapper">
		<div id='sidebarmenu'></div>
		<div id="content-wrapper" class="d-flex flex-column">
			<div id="content">
				<div class="eat-toolbars"></div>
				<div class="container-fluid">
					<div class="maxes01">
						<ul class="maxes02">
							<li id="list" class="maxes02_1"><a href="#maxes02_1_1">List</a></li>
							<li id="detailrec" class="maxes02_2"><a href="#maxes02_1_2">Doc. Reference</a></li>
						</ul>
						<div class="maxes04 shadow">
							
							<!-- TAB 1: DAFTAR DOCUMENT REFERENCES (LIST) -->
							<div id="maxes02_1_1" class="tab maxes02_1">
								<div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
									<div class='eat_apptitle'></div>
								</div>
								<div class="row eatfix">
									<div class="col-md-12">
										<div class="page-header-list">
											<div class="tablelist">
												<table id="mxtable_docreference" class="display"></table>
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- TAB 2: DETAIL DOCUMENT REFERENCE -->
							<div id="maxes02_1_2" class="maxes03">
								<div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
									<div class='eat_apptitle'></div>
								</div>

								<!-- Bagian Identitas Utama Dokumen Referensi -->
								<div class="row eatfix">
									<div class="col-md-4 page-header">
										<table class="tbldata">
											<tr>
												<td>Reference Num.</td>
												<td>
													<input type="text" data-attribute="docreferencenum" data-input="required" data-key="value" data-type="upper">
												</td>
											</tr>
											<tr>
												<td>Ref. Type</td>
												<td>
													<input type="text" data-attribute="referencetype" data-input="required" placeholder="PERDIR / ISO / ASME / OEM">
												</td>
											</tr>
											<tr>
												<td>Ref. Title</td>
												<td>
													<input type="text" data-attribute="referencetitle" data-input="required" style="width: 100%;" placeholder="Judul dokumen referensi...">
												</td>
											</tr>
										</table>
									</div>
									
									<div class="col-md-4">
										<table class="tbldata">
											<tr>
												<td>Ref. Number</td>
												<td>
													<input type="text" data-attribute="referencenumber" data-input="required" placeholder="e.g. ISO 9001:2015 / PERDIR.001">
												</td>
											</tr>
											<tr>
												<td>Publisher</td>
												<td>
													<input type="text" data-attribute="publisher" placeholder="e.g. PLN Pusat, ISO Org, ASME">
												</td>
											</tr>
											<tr>
												<td>Issue Date</td>
												<td>
													<input type="text" data-attribute="issuedate" data-type="date">
												</td>
											</tr>
										</table>
									</div>

									<div class="col-md-4">
										<table class="tbldata">
											
										</table>
									</div>
								</div>

								<!-- Bagian Deskripsi dan Catatan Penerapan (Remarks) -->
								<div class="row eatfix" style="border-top: 1px solid #e3e6f0; padding-top: 15px; margin-top: 15px;">
									<div class="col-md-6">
										<h6>Reference Description</h6>
										<table class="tbldata" style="width: 100%;">
											<tr>
												<td style="vertical-align: top; width: 120px;">Description</td>
												<td>
													<textarea data-attribute="description" rows="5" style="width: 100%; border: 1px solid #d1d3e2; border-radius: 4px; padding: 6px;" placeholder="Ringkasan isi atau klausul penting dari dokumen rujukan ini..."></textarea>
												</td>
											</tr>
										</table>
									</div>
									<div class="col-md-6">
										<h6>Application Remarks</h6>
										<table class="tbldata" style="width: 100%;">
											<tr>
												<td style="vertical-align: top; width: 120px;">Remarks</td>
												<td>
													<textarea data-attribute="remarks" rows="5" style="width: 100%; border: 1px solid #d1d3e2; border-radius: 4px; padding: 6px;" placeholder="Catatan bagaimana rujukan ini diterapkan pada prosedur..."></textarea>
												</td>
											</tr>
										</table>
									</div>
								</div>

								<!-- Bagian Audit Trail -->
								<div class="row eatfix" style="border-top: 1px solid #e3e6f0; padding-top: 15px; margin-top: 15px;">
									<div class="col-md-4">
										<table class="tbldata">
											<tr>
												<td>Enter By</td>
												<td>
													<input type="text" data-attribute="enterby" data-input="readonly">
												</td>
											</tr>
											<tr>
												<td>Enter Date</td>
												<td>
													<input type="text" data-attribute="enterdate" data-type="date" data-input="readonly">
												</td>
											</tr>
											<tr>
												<td>Change By</td>
												<td>
													<input type="text" data-attribute="changeby" data-input="readonly">
												</td>
											</tr>
											<tr>
												<td>Change Date</td>
												<td>
													<input type="text" data-attribute="changedate" data-type="date" data-input="readonly">
												</td>
											</tr>
										</table>
									</div>
								</div>

							</div>

						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</body>

</html>